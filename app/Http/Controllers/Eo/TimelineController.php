<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Resources\JadwalRundownResource;
use App\Models\Event;
use App\Support\FormatTanggal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Timeline & Kalender EO (PBI-068): menyusun rundown dan jadwal sebuah event.
 * Penyimpanan rundown memakai API yang sudah ada (InformasiPublikEventController).
 */
class TimelineController extends Controller
{
    public function index(Request $request): Response
    {
        $eo = $request->user()->eo;

        abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

        $daftar = $eo->events()->orderBy('tanggal_mulai')->get();

        $terpilih = $this->pilihEvent($request, $daftar);

        return Inertia::render('eo/timeline/Index', [
            'events' => $daftar->map(fn (Event $event) => [
                'id' => $event->event_id,
                'nama' => $event->nama_event,
                'periode' => $this->periode($event),
            ])->values(),
            'event' => $terpilih ? [
                'id' => $terpilih->event_id,
                'nama' => $terpilih->nama_event,
                'status' => $terpilih->status_event,
                'periode' => $this->periode($terpilih),
                'tanggal_mulai' => $terpilih->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $terpilih->tanggal_selesai->toDateString(),
                'dapat_diubah' => $terpilih->dapatDiubah(),
            ] : null,
            'rundown' => $terpilih
                ? JadwalRundownResource::collection($terpilih->timeline()->orderBy('waktu_mulai')->get())->resolve($request)
                : [],
        ]);
    }

    // Event dipilih lewat ?event=ID dan harus milik EO; tanpa parameter dipakai
    // event yang belum berakhir terdekat, atau event terakhir jika semuanya sudah lewat.
    private function pilihEvent(Request $request, $daftar): ?Event
    {
        if ($request->filled('event')) {
            $dipilih = $daftar->firstWhere('event_id', (int) $request->query('event'));

            abort_if($dipilih === null, 404);

            return $dipilih;
        }

        return $daftar->first(fn (Event $event) => $event->tanggal_selesai->gte(today()))
            ?? $daftar->last();
    }

    private function periode(Event $event): string
    {
        $mulai = FormatTanggal::ringkas($event->tanggal_mulai);

        return $event->tanggal_selesai->isSameDay($event->tanggal_mulai)
            ? $mulai
            : $mulai.' - '.FormatTanggal::ringkas($event->tanggal_selesai);
    }
}
