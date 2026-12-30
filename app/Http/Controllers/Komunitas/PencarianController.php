<?php

namespace App\Http\Controllers\Komunitas;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\Tugas;
use App\Models\User;
use App\Support\FormatTanggal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pencarian informasi event, jadwal, dan tugas untuk Komunitas Lokal
 * (F-15 / PBI-094). Hasil dibatasi pada event yang keanggotaannya diterima.
 */
class PencarianController extends Controller
{
    private const STATUS_EVENT_DAPAT_DIAKSES = [
        Event::STATUS_DIPUBLIKASIKAN,
        Event::STATUS_DITUTUP,
        Event::STATUS_DIARSIPKAN,
    ];

    public function index(Request $request): Response
    {
        /** @var User $komunitas */
        $komunitas = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));

        $events = collect();
        $jadwal = collect();
        $tugas = collect();

        if ($kataKunci !== '') {
            $cari = '%'.$kataKunci.'%';

            $eventIds = KeanggotaanEvent::query()
                ->where('akun_id', $komunitas->id)
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
                ->whereHas('event', fn ($event) => $event
                    ->whereIn('status_event', self::STATUS_EVENT_DAPAT_DIAKSES))
                ->pluck('event_id');

            $events = Event::query()
                ->whereIn('event_id', $eventIds)
                ->where(function ($query) use ($cari) {
                    $query->where('nama_event', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhere('lokasi', 'like', $cari)
                        ->orWhere('kategori_event', 'like', $cari);
                })
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(fn (Event $item) => [
                    'id' => $item->event_id,
                    'nama' => $item->nama_event,
                    'deskripsi' => $item->deskripsi,
                    'lokasi' => $item->lokasi,
                    'kategori' => $item->kategori_event,
                    'tanggal_mulai' => FormatTanggal::tanggal($item->tanggal_mulai),
                    'tanggal_selesai' => FormatTanggal::tanggal($item->tanggal_selesai),
                    'href' => route('komunitas.events.show', $item->event_id, false),
                ]);

            $jadwal = Timeline::query()
                ->whereIn('event_id', $eventIds)
                ->where(function ($query) use ($cari) {
                    $query->where('judul_aktivitas', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->with('event')
                ->orderBy('waktu_mulai')
                ->get()
                ->map(function (Timeline $item) {
                    $event = $item->event;

                    return [
                        'id' => $item->timeline_id,
                        'judul' => $item->judul_aktivitas,
                        'deskripsi' => $item->deskripsi,
                        'event' => $event instanceof Event ? $event->nama_event : null,
                        'waktu_mulai' => FormatTanggal::iso($item->waktu_mulai),
                        'waktu_selesai' => FormatTanggal::iso($item->waktu_selesai),
                        'href' => route('komunitas.events.show', $item->event_id, false),
                    ];
                });

            $tugas = Tugas::query()
                ->whereIn('event_id', $eventIds)
                ->where('penerima_akun_id', $komunitas->id)
                ->where(function ($query) use ($cari) {
                    $query->where('judul', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->with('event')
                ->orderBy('tanggal_deadline')
                ->get()
                ->map(function (Tugas $item) {
                    $event = $item->event;

                    return [
                        'id' => $item->tugas_id,
                        'judul' => $item->judul,
                        'deskripsi' => $item->deskripsi,
                        'event' => $event instanceof Event ? $event->nama_event : null,
                        'status' => $item->status_tugas,
                        'deadline' => FormatTanggal::iso($item->tanggal_deadline),
                        'href' => route('komunitas.events.show', $item->event_id, false),
                    ];
                });
        }

        return Inertia::render('komunitas/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'events' => $events,
                'jadwal' => $jadwal,
                'tugas' => $tugas,
            ],
        ]);
    }
}
