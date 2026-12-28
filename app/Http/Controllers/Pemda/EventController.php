<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pemda\StoreSuratIzinRequest;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\Tugas;
use App\Models\KeanggotaanEvent;
use App\Services\Dashboard\PengunjungDashboardService;
use App\Services\ForumAksesService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function index(
        Request $request,
        PengunjungDashboardService $katalog
    ): Response {
        $data = $katalog->katalog(
            $request->only(['q', 'kategori', 'kota', 'urut']),
            $request->user()->id
        );

        /** @var LengthAwarePaginator $halaman */
        $halaman = $data['events'];

        $halaman->through(fn (array $kartu) => [
            ...$kartu,
            'href' => route(
                'pemda.events.show',
                (int) $kartu['id'],
                false
            ),
        ]);

        return Inertia::render('pemda/events/Index', $data);
    }

    public function show(
        Request $request,
        Event $event,
        PengunjungDashboardService $katalog,
        ForumAksesService $akses
    ): Response {
        $tersediaUmum = $event->status_event === Event::STATUS_DIPUBLIKASIKAN
            && $event->tanggal_selesai->endOfDay()->isFuture();

        abort_unless(
            $tersediaUmum || $akses->bolehMengakses($request->user(), $event),
            404
        );

        $data = $katalog->detailEvent($event);
        // PBI-084: Memeriksa apakah Pemda merupakan anggota event yang diterima.
        $pemda = $request->user();

        $tugasPemda = $event->tugas()
            ->where('penerima_akun_id', $pemda->id)
            ->orderBy('tanggal_deadline')
            ->get()
            ->map(fn (Tugas $tugas) => [
                'id' => $tugas->tugas_id,
                'judul' => $tugas->judul,
                'deskripsi' => $tugas->deskripsi,
                'deadline' => $tugas->tanggal_deadline?->toIso8601String(),
                'status_tugas' => $tugas->status_tugas,
            ])
            ->all();

        $data['event']['tugas_pemda'] = $tugasPemda;
        $data['event']['dapat_melihat_riwayat'] = KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $request->user()->id)
            ->where(
                'status_keanggotaan',
                KeanggotaanEvent::STATUS_DITERIMA
            )
            ->exists();

        // Berkas permohonan izin dari EO.
        $data['event']['permohonan_izin'] = $event->dokumen()
            ->where(
                'jenis',
                DokumenEvent::JENIS_PERMOHONAN_IZIN
            )
            ->orderByDesc('tanggal_upload')
            ->get()
            ->map(fn (DokumenEvent $dokumen) => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'unduh_url' => route(
                    'pemda.events.dokumen-permohonan-izin',
                    [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ],
                    false
                ),
            ])
            ->all();

        // Surat izin yang sudah diproses Pemda.
        $data['event']['surat_izin'] = $event->dokumen()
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
            ])
            ->all();

        return Inertia::render(
            'pemda/events/Show',
            $data
        );
    }

    /**
     * PBI-057: Mengunggah surat izin balasan dari Pemda.
     */
    public function storeSuratIzin(
        StoreSuratIzinRequest $request,
        Event $event
    ): JsonResponse {
        $this->pastikanEventTersedia($event);

        $file = $request->file('file');

        $lokasi = $file->store(
            "dokumen-event/{$event->event_id}/surat-izin",
            'local'
        );

        if (! $lokasi) {
            return response()->json([
                'message' => 'Surat izin gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        $dokumen = $event->dokumen()->create([
            'pengunggah_akun_id' => $request->user()->id,
            'nama_dokumen' => $request->validated('nama_dokumen'),
            'jenis' => DokumenEvent::JENIS_SURAT_IZIN,
            'lokasi_file' => $lokasi,
            'tanggal_upload' => now(),
        ]);

        return response()->json([
            'message' => 'Surat izin berhasil diunggah dan tersimpan.',
            'data' => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'jenis' => $dokumen->jenis,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * PBI-056: Mengunduh permohonan izin yang diajukan EO.
     */
    public function downloadPermohonanIzin(
        Event $event,
        DokumenEvent $dokumen
    ): StreamedResponse {
        $this->pastikanEventTersedia($event);

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_PERMOHONAN_IZIN,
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

    private function pastikanEventTersedia(Event $event): void
    {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );
    }
}
