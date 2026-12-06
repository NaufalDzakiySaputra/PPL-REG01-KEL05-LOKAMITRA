<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\JadwalEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Timeline & Kalender untuk peran mitra (F-11). Satu controller dipakai semua
 * peran; role dibatasi oleh middleware pada route masing-masing peran.
 * Komunitas Lokal: PBI-069.
 */
class TimelineController extends Controller
{
    public function __construct(private readonly JadwalEventService $jadwal) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $daftar = $this->jadwal->eventDiikuti($user);
        $terpilih = $this->jadwal->pilihEvent($daftar, $request);
        $item = $terpilih ? $this->jadwal->itemJadwal($terpilih, $user, $request) : [];

        $alamatEvent = $user->role.'.events.index';

        return Inertia::render('mitra/timeline/Index', [
            'path' => '/'.$request->path(),
            'alamatEvent' => Route::has($alamatEvent) ? route($alamatEvent, [], false) : null,
            'events' => $daftar->map(fn (Event $event) => [
                'id' => $event->event_id,
                'nama' => $event->nama_event,
                'periode' => $this->jadwal->periode($event),
            ])->values(),
            'event' => $terpilih ? [
                'id' => $terpilih->event_id,
                'nama' => $terpilih->nama_event,
                'lokasi' => $terpilih->lokasi,
                'periode' => $this->jadwal->periode($terpilih),
                'tanggal_mulai' => $terpilih->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $terpilih->tanggal_selesai->toDateString(),
            ] : null,
            'jadwal' => $item,
            'ringkasan' => [
                'agenda' => collect($item)->where('jenis', 'rundown')->count(),
                'tenggat' => collect($item)->where('jenis', 'tenggat')->count(),
            ],
        ]);
    }
}
