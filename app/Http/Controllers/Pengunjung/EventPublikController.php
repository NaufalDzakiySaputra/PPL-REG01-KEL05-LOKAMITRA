<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use App\Services\Dashboard\PengunjungDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Daftar event publik (F-06): dapat diakses tanpa login.
class EventPublikController extends Controller
{
    public function index(
        Request $request,
        PengunjungDashboardService $katalog
    ): Response {
        return Inertia::render(
            'Event/Index',
            $katalog->katalog(
                $request->only(['q', 'kategori', 'kota', 'urut'])
            )
        );
    }

    // Detail event publik: bisa dilihat tanpa login sebelum mendaftar.
    public function show(
        Request $request,
        Event $event,
        PengunjungDashboardService $katalog
    ): Response {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );

        $data = $katalog->detailEvent($event);
        $user = $request->user();

        // null berarti bukan Pengunjung, sehingga tombol disembunyikan.
        $data['event']['sudah_terdaftar'] = $user?->role === User::ROLE_PENGUNJUNG
            ? KeanggotaanEvent::query()
                ->where('event_id', $event->event_id)
                ->where('akun_id', $user->id)
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
                ->exists()
            : null;

        return Inertia::render('Event/Show', $data);
    }

    // Unduh dokumen/layout milik event yang masih dipublikasikan.
    // Dokumen permohonan izin hanya dapat diakses melalui route Pemda.
    public function unduhDokumen(
        Event $event,
        DokumenEvent $dokumen
    ): StreamedResponse {
        // Pastikan dokumen merupakan milik event terkait.
        abort_unless(
            $dokumen->event_id === $event->event_id,
            404
        );

        // Dokumen permohonan izin tidak boleh diunduh publik.
        abort_unless(
            in_array(
                $dokumen->jenis,
                DokumenEvent::DAFTAR_JENIS_PUBLIK,
                true
            ),
            404
        );
        // Pastikan event masih dipublikasikan.
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );

        // Pastikan file tersedia.
        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404
        );

        return Storage::disk('local')->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }
}
