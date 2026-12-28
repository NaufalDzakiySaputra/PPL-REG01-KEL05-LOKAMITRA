<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Support\FormatTanggal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman laporan evaluasi event untuk EO (F-13 / PBI-079).
 * Hanya EO pemilik event yang dapat melihat laporan event tersebut.
 */
class LaporanEvaluasiController extends Controller
{
    public function index(Request $request): Response
    {
        $eo = $request->user()->eo;

        abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

        // Event milik EO yang sudah ditutup atau sudah memiliki laporan.
        $events = $eo->events()
            ->where(function ($query) {
                $query->where('status_event', Event::STATUS_DITUTUP)
                    ->orWhereHas('laporanEvaluasi');
            })
            ->with('laporanEvaluasi')
            ->orderByDesc('tanggal_ditutup')
            ->orderByDesc('tanggal_selesai')
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->event_id,
                'nama' => $event->nama_event,
                'kategori' => $event->kategori_event,
                'lokasi' => $event->lokasi,
                'periode' => $this->periode($event),
                'status' => $event->status_event,
                'punya_laporan' => $event->laporanEvaluasi !== null,
                'tanggal_disimpan' => $event->laporanEvaluasi?->tanggal_disimpan
                    ? FormatTanggal::denganJam($event->laporanEvaluasi->tanggal_disimpan)
                    : null,
            ])
            ->all();

        return Inertia::render('eo/laporan/Index', [
            'events' => $events,
        ]);
    }

    public function show(Request $request, int $event): Response
    {
        $this->pastikanPemilik($request, $event);

        // Query laporan evaluasi berdasarkan ID event, lengkap dengan
        // relasi event dan identitas EO pemilik.
        $dataEvent = Event::query()
            ->with('eo.akun')
            ->findOrFail($event);

        $laporan = LaporanEvaluasi::query()
            ->with(['event', 'eo'])
            ->where('event_id', $dataEvent->event_id)
            ->first();

        return Inertia::render('eo/laporan/Show', [
            'event' => [
                'id' => $dataEvent->event_id,
                'nama' => $dataEvent->nama_event,
                'kategori' => $dataEvent->kategori_event,
                'lokasi' => $dataEvent->lokasi,
                'periode' => $this->periode($dataEvent),
                'status' => $dataEvent->status_event,
                'tanggal_ditutup' => $dataEvent->tanggal_ditutup
                    ? FormatTanggal::denganJam($dataEvent->tanggal_ditutup)
                    : null,
            ],
            'eo' => [
                'id' => $dataEvent->eo?->eo_id,
                'nama_organisasi' => $dataEvent->eo?->nama_eo_organisasi,
                'nama_akun' => $dataEvent->eo?->akun?->name,
            ],
            'laporan' => $laporan ? $this->format($laporan) : null,
        ]);
    }

    /**
     * Memastikan event ada dan milik EO yang sedang login.
     */
    private function pastikanPemilik(Request $request, int $eventId): void
    {
        $event = Event::query()->findOrFail($eventId);

        abort_unless(
            $request->user()->eo?->eo_id === $event->eo_id,
            403,
            'Anda bukan pemilik event ini.'
        );
    }

    private function periode(Event $event): string
    {
        $mulai = FormatTanggal::ringkas($event->tanggal_mulai);

        return $event->tanggal_selesai->isSameDay($event->tanggal_mulai)
            ? $mulai
            : $mulai.' - '.FormatTanggal::ringkas($event->tanggal_selesai);
    }

    private function format(LaporanEvaluasi $laporan): array
    {
        return [
            'id' => $laporan->laporan_evaluasi_id,
            'event_id' => $laporan->event_id,
            'eo_id' => $laporan->eo_id,
            'ringkasan' => $laporan->ringkasan,
            'evaluasi' => $laporan->evaluasi,
            'kendala' => $laporan->kendala,
            'rekomendasi' => $laporan->rekomendasi,
            'tanggal_disimpan' => $laporan->tanggal_disimpan?->toIso8601String(),
            'tanggal_disimpan_format' => $laporan->tanggal_disimpan
                ? FormatTanggal::panjang($laporan->tanggal_disimpan)
                    .' pukul '.$laporan->tanggal_disimpan->format('H:i')
                : null,
        ];
    }
}
