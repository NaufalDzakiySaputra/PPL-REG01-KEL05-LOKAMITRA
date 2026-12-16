<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Services\Dashboard\PengunjungDashboardService;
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
            $request->only(['q', 'kategori', 'kota', 'urut'])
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
        Event $event,
        PengunjungDashboardService $katalog
    ): Response {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );

        $data = $katalog->detailEvent($event);

        // Daftar dokumen khusus permohonan izin.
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

        return Inertia::render(
            'pemda/events/Show',
            $data
        );
    }

    /**
     * PBI-056:
     * Mengunduh berkas permohonan izin oleh Pemerintah Daerah.
     */
    public function downloadPermohonanIzin(
        Event $event,
        DokumenEvent $dokumen
    ): StreamedResponse {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_PERMOHONAN_IZIN,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404
        );

        return Storage::disk('local')->download(
            $dokumen->lokasi_file,
            $dokumen->nama_dokumen
        );
    }
}