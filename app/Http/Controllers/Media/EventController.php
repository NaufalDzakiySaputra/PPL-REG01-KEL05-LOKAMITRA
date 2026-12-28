<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\Tugas;
use App\Services\Dashboard\PengunjungDashboardService;
use App\Services\ForumAksesService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Informasi event publik untuk Media (F-06 / PBI-042).
 * Hanya event yang sudah dipublikasikan Admin dan belum lewat tanggal selesai
 * yang boleh dilihat, termasuk rundown dan kontak penyelenggaranya.
 */
class EventController extends Controller
{
    // Daftar event yang sudah dipublikasikan beserta filter katalog publik.
    public function index(Request $request, PengunjungDashboardService $katalog): Response
    {
        $data = $katalog->katalog($request->only(['q', 'kategori', 'kota', 'urut']));

        /** @var LengthAwarePaginator $halaman */
        $halaman = $data['events'];

        // Kartu diarahkan ke detail di area media, bukan halaman publik.
        $halaman->through(fn (array $kartu) => [
            ...$kartu,
            'href' => route('media.events.show', (int) $kartu['id'], false),
        ]);

        return Inertia::render('media/events/Index', $data);
    }

    // Detail event beserta rundown, kontak, dan identitas penyelenggara.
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
            404,
        );

        $data = $katalog->detailEvent($event);

        // Data profil EO ini hanya ditambahkan di area media. Service katalog
        // sengaja tidak diubah agar halaman publik dan peran lain tetap sama.
        $data['event']['penyelenggara'] = [
            'nama' => $event->eo->nama_eo_organisasi,
            'website' => $event->eo->website_media_sosial,
            'alamat' => $event->eo->alamat_kantor,
        ];

        $dapatAksesMateri = $akses->bolehMengakses($request->user(), $event);

        $data['event']['dapat_akses_materi_promosi'] = $dapatAksesMateri;
        $data['event']['materi_promosi'] = $dapatAksesMateri
            ? $event->dokumen()
                ->materiPromosiEvent()
                ->get()
                ->map(fn (DokumenEvent $dokumen) => [
                    'id' => $dokumen->dokumen_event_id,
                    'nama' => $dokumen->nama_dokumen,
                    'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                    'unduh_url' => route(
                        'api.v1.media.events.materi-promosi.download',
                        [
                            $event->event_id,
                            $dokumen->dokumen_event_id,
                        ],
                        false
                    ),
                ])
                ->all()
            : [];

                // PBI-067: Mengambil tugas publikasi yang diberikan kepada Media.
        $media = $request->user();

        $tugasMedia = $event->tugas()
            ->where('penerima_akun_id', $media->id)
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

        $data['event']['tugas_media'] = $tugasMedia;

        return Inertia::render('media/events/Show', $data);
    }
}
