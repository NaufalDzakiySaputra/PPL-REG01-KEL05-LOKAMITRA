<?php

namespace App\Http\Controllers\Komunitas;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Tugas;
use App\Services\Dashboard\PengunjungDashboardService;
use App\Services\ForumAksesService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Informasi event publik untuk Komunitas Lokal (F-06 / PBI-040).
 * Hanya event yang sudah dipublikasikan Admin dan belum lewat tanggal selesai
 * yang boleh dilihat, termasuk jadwal kegiatan dan rundown-nya.
 */
class EventController extends Controller
{
    // Daftar event yang sudah dipublikasikan beserta filter katalog publik.
    public function index(Request $request, PengunjungDashboardService $katalog): Response
    {
        $data = $katalog->katalog($request->only(['q', 'kategori', 'kota', 'urut']));

        /** @var LengthAwarePaginator $halaman */
        $halaman = $data['events'];

        // Kartu diarahkan ke detail di area komunitas, bukan halaman publik.
        $halaman->through(fn (array $kartu) => [
            ...$kartu,
            'href' => route('komunitas.events.show', (int) $kartu['id'], false),
        ]);

        return Inertia::render('komunitas/events/Index', $data);
    }

    // Detail event beserta jadwal kegiatan yang sudah dipublikasikan.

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

        // PBI-065: Mengambil tugas yang diberikan kepada Komunitas Lokal.
        $komunitas = $request->user();

        $tugasKomunitas = $event->tugas()
            ->where('penerima_akun_id', $komunitas->id)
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

        $data['event']['tugas_komunitas'] = $tugasKomunitas;

        $data['event']['punya_riwayat'] = KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $komunitas->id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->exists();

        return Inertia::render('komunitas/events/Show', $data);
    }
}
