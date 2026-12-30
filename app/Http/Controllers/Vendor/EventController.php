<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\Tugas;
use App\Services\AksesKesepakatanEventService;
use App\Services\Dashboard\PengunjungDashboardService;
use App\Services\ForumAksesService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Informasi event publik untuk Vendor/UMKM (F-06 / PBI-039).
 * Hanya event yang sudah dipublikasikan Admin dan belum lewat tanggal selesai
 * yang boleh dilihat, termasuk rundown kegiatannya.
 */
class EventController extends Controller
{
    // Daftar event yang sudah dipublikasikan beserta filter katalog publik.
    public function index(Request $request, PengunjungDashboardService $katalog): Response
    {
        $data = $katalog->katalog($request->only(['q', 'kategori', 'kota', 'urut']));

        /** @var LengthAwarePaginator $halaman */
        $halaman = $data['events'];

        // Kartu diarahkan ke detail di area vendor, bukan halaman publik.
        $halaman->through(fn (array $kartu) => [
            ...$kartu,
            'href' => route('vendor.events.show', (int) $kartu['id'], false),
        ]);

        return Inertia::render('vendor/events/Index', $data);
    }

    // Detail event beserta rundown kegiatan yang sudah dipublikasikan.
    public function show(
        Request $request,
        Event $event,
        PengunjungDashboardService $katalog,
        AksesKesepakatanEventService $akses,
        ForumAksesService $forumAkses
    ): Response {
        $tersediaUmum = $event->status_event === Event::STATUS_DIPUBLIKASIKAN
            && $event->tanggal_selesai->endOfDay()->isFuture();

        abort_unless(
            $tersediaUmum || $forumAkses->bolehMengakses($request->user(), $event),
            404
        );

        $vendor = $request->user();

        $data = $katalog->detailEvent($event);
        $tugasVendor = $event->tugas()
            ->where('penerima_akun_id', $vendor->id)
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

        // Vendor hanya dapat mengunggah jika kerja sama sudah diterima.
        $dapatUnggah = $akses->vendorSudahDisepakati(
            $vendor,
            $event
        );

        // Vendor hanya melihat dokumen kesepakatan milik akunnya.
        $dokumenKesepakatan = [];

        if ($dapatUnggah) {
            $dokumenKesepakatan = $event->dokumen()
                ->where(
                    'jenis',
                    DokumenEvent::JENIS_KESEPAKATAN
                )
                ->where('pengunggah_akun_id', $vendor->id)
                ->orderByDesc('tanggal_upload')
                ->get()
                ->map(fn (DokumenEvent $dokumen) => [
                    'id' => $dokumen->dokumen_event_id,
                    'nama' => $dokumen->nama_dokumen,
                    'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                    'unduh_url' => route(
                        'api.v1.vendor.events.dokumen-kesepakatan.download',
                        [
                            $event->event_id,
                            $dokumen->dokumen_event_id,
                        ],
                        false
                    ),
                ])
                ->all();
        }

        $data['event']['dapat_unggah_kesepakatan'] = $dapatUnggah;
        $data['event']['tugas_vendor'] = $tugasVendor;
        $data['event']['dokumen_kesepakatan'] = $dokumenKesepakatan;
        $data['event']['punya_riwayat'] = $akses->vendorTerlibat($vendor, $event);

        return Inertia::render(
            'vendor/events/Show',
            $data
        );
    }
}
