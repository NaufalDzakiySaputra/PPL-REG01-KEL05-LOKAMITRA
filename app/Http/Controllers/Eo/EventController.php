<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Services\AksesKesepakatanEventService;
use App\Support\FormatTanggal;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $eo = $request->user()->eo;

        abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

        $events = $eo->events()
            ->latest('created_at')
            ->paginate(10)
            ->through(fn (Event $event) => [
                'id' => $event->event_id,
                'nama' => $event->nama_event,
                'kategori' => $event->kategori_event,
                'lokasi' => $event->lokasi,
                'periode' => $this->periode($event),
                'status' => $event->status_event,
            ]);

        return Inertia::render('eo/events/Index', [
            'events' => $events,
        ]);
    }

    public function create(Request $request): Response
    {
        abort_if(
            $request->user()->eo === null,
            403,
            'Profil EO tidak ditemukan.'
        );

        return Inertia::render('eo/events/Create', [
            'kategori' => config('lokamitra.kategori_event', []),
        ]);
    }

    public function show(Request $request, Event $event, AksesKesepakatanEventService $akses): Response
    {
        $this->pastikanPemilik($request, $event);

        $data = $this->detail($event);

        // Surat izin hasil pemrosesan Pemda.
        $data['surat_izin'] = $event->dokumen()
            ->where(
                'jenis',
                DokumenEvent::JENIS_SURAT_IZIN
            )
            ->orderByDesc('tanggal_upload')
            ->get()
            ->map(fn (DokumenEvent $dokumen) => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'unduh_url' => route(
                    'eo.events.surat-izin.download',
                    [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ],
                    false
                ),
            ])
            ->all();
        // PBI-058: Dokumen kesepakatan dari Vendor yang sudah diterima.
        $data['dokumen_kesepakatan'] = $event->dokumen()
            ->where(
                'jenis',
                DokumenEvent::JENIS_KESEPAKATAN
            )
            ->with('pengunggah:id,name,role')
            ->orderByDesc('tanggal_upload')
            ->get()
            ->filter(function (DokumenEvent $dokumen) use ($event, $akses) {
                return $dokumen->pengunggah !== null
                    && $akses->vendorSudahDisepakati(
                        $dokumen->pengunggah,
                        $event
                    );
            })
            ->map(fn (DokumenEvent $dokumen) => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'vendor' => $dokumen->pengunggah->name,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'unduh_url' => route(
                    'eo.events.dokumen-kesepakatan.download',
                    [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ],
                    false
                ),
            ])
            ->values()
            ->all();

        // PBI-059: Kajian pendukung yang diunggah Akademisi.
        $data['kajian_akademisi'] = $event->dokumen()
            ->kajianAkademisiSah($event->event_id)
            ->with('pengunggah:id,name,role')
            ->orderByDesc('tanggal_upload')
            ->get()
            ->map(fn (DokumenEvent $dokumen) => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'pengunggah' => $dokumen->pengunggah?->name,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'unduh_url' => route(
                    'api.v1.events.dokumen-kajian.download',
                    [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ],
                    false
                ),
            ])
            ->all();

        // PBI-060: Materi promosi yang dibagikan EO untuk Media.
        $data['materi_promosi'] = $event->dokumen()
            ->materiPromosiEvent()
            ->get()
            ->map(fn (DokumenEvent $dokumen) => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'jenis' => $dokumen->jenis,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
            ])
            ->all();

        // PBI-078: laporan evaluasi event yang sudah disusun EO.
        $laporan = $event->laporanEvaluasi;
        $data['laporan_evaluasi'] = $laporan ? [
            'id' => $laporan->laporan_evaluasi_id,
            'ringkasan' => $laporan->ringkasan,
            'evaluasi' => $laporan->evaluasi,
            'kendala' => $laporan->kendala,
            'rekomendasi' => $laporan->rekomendasi,
            'tanggal_disimpan' => $laporan->tanggal_disimpan?->toIso8601String(),
        ] : null;

        return Inertia::render('eo/events/Show', [
            'event' => $data,
        ]);

    }

    /**
     * PBI-058: EO pemilik event mengunduh dokumen kesepakatan.
     */
    public function downloadDokumenKesepakatan(
        Request $request,
        Event $event,
        DokumenEvent $dokumen,
        AksesKesepakatanEventService $akses
    ): StreamedResponse {
        // Pastikan event milik EO yang sedang login.
        $this->pastikanPemilik($request, $event);

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_KESEPAKATAN,
            404
        );

        // Pastikan pengunggah merupakan Vendor yang kerja samanya diterima.
        $vendor = $dokumen->pengunggah;

        abort_unless(
            $vendor !== null
                && $akses->vendorSudahDisepakati($vendor, $event),
            403
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }

    public function edit(Request $request, Event $event): Response
    {
        $this->pastikanPemilik($request, $event);

        abort_unless(
            $event->dapatDiubah(),
            403,
            'Event ini tidak dapat diubah.'
        );

        return Inertia::render('eo/events/Edit', [
            'event' => $this->detail($event),
            'kategori' => config('lokamitra.kategori_event', []),
        ]);
    }

    /**
     * PBI-057: EO hanya dapat mengunduh surat izin
     * dari event miliknya sendiri.
     */
    public function downloadSuratIzin(
        Request $request,
        Event $event,
        DokumenEvent $dokumen
    ): StreamedResponse {
        $this->pastikanPemilik($request, $event);

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_SURAT_IZIN,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }

    private function pastikanPemilik(
        Request $request,
        Event $event
    ): void {
        abort_unless(
            $request->user()->eo?->eo_id === $event->eo_id,
            403,
            'Anda bukan pemilik event ini.'
        );
    }

    private function periode(Event $event): string
    {
        $mulai = FormatTanggal::ringkas($event->tanggal_mulai);

        return $event->tanggal_selesai->isSameDay($event->tanggal_mulai)
            ? $mulai
            : $mulai.' - '.FormatTanggal::ringkas($event->tanggal_selesai);
    }

    private function detail(Event $event): array
    {
        return [
            'id' => $event->event_id,
            'nama' => $event->nama_event,
            'kategori' => $event->kategori_event,
            'lokasi' => $event->lokasi,
            'deskripsi' => $event->deskripsi,
            'informasi_regulasi' => $event->informasi_regulasi,
            'tanggal_mulai' => $event->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $event->tanggal_selesai->toDateString(),
            'periode' => $this->periode($event),
            'status' => $event->status_event,
            'dapat_diubah' => $event->dapatDiubah(),
            'diperbarui' => FormatTanggal::denganJam($event->updated_at),
            'dapat_ditutup' => $event->dapatDitutup(),
            'siap_diarsipkan' => $event->status_event === Event::STATUS_DITUTUP,
            'tanggal_ditutup' => $event->tanggal_ditutup
                ? FormatTanggal::denganJam($event->tanggal_ditutup)
                : null,
        ];
    }
}
