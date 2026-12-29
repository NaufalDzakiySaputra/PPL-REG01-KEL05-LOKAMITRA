<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PencarianController extends Controller
{
    public function index(Request $request): Response
    {
        $kataKunci = trim((string) $request->query('q', ''));

        $dokumen = collect();
        $events = collect();

        if ($kataKunci !== '') {
            $cari = '%' . $kataKunci . '%';

            // Hanya event yang keanggotaannya telah diterima.
            $eventIds = KeanggotaanEvent::query()
                ->where('akun_id', $request->user()->id)
                ->where(
                    'status_keanggotaan',
                    KeanggotaanEvent::STATUS_DITERIMA
                )
                ->pluck('event_id');

            // Pencarian dokumen perizinan.
            $dokumen = DokumenEvent::query()
                ->whereIn('event_id', $eventIds)
                ->whereIn('jenis', [
                    DokumenEvent::JENIS_PERMOHONAN_IZIN,
                    DokumenEvent::JENIS_SURAT_IZIN,
                ])
                ->where(function ($query) use ($cari) {
                    $query->where('nama_dokumen', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->with('event')
                ->latest('tanggal_upload')
                ->get()
                ->map(fn (DokumenEvent $item) => [
                    'id' => $item->dokumen_event_id,
                    'nama' => $item->nama_dokumen,
                    'jenis' => $item->jenis,
                    'event' => $item->event?->nama_event,
                    'tanggal' => $item->tanggal_upload?->toIso8601String(),
                    'url' => $item->jenis === DokumenEvent::JENIS_PERMOHONAN_IZIN
                        ? route(
                            'pemda.events.dokumen-permohonan-izin',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        )
                        : null,
                ]);

            // Pencarian informasi event.
            $events = Event::query()
                ->whereIn('event_id', $eventIds)
                ->where(function ($query) use ($cari) {
                    $query->where('nama_event', 'like', $cari)
                        ->orWhere('lokasi', 'like', $cari)
                        ->orWhere('kategori_event', 'like', $cari);
                })
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(fn (Event $event) => [
                    'id' => $event->event_id,
                    'nama' => $event->nama_event,
                    'lokasi' => $event->lokasi,
                    'kategori' => $event->kategori_event,
                    'tanggal_mulai' => $event->tanggal_mulai?->toDateString(),
                    'tanggal_selesai' => $event->tanggal_selesai?->toDateString(),
                    'href' => route(
                        'pemda.events.show',
                        $event->event_id,
                        false
                    ),
                ]);
        }

        return Inertia::render('pemda/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'dokumen' => $dokumen,
                'events' => $events,
            ],
        ]);
    }
}
