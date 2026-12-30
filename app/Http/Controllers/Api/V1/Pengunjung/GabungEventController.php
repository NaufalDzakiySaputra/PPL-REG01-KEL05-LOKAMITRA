<?php

namespace App\Http\Controllers\Api\V1\Pengunjung;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GabungEventController extends Controller
{
    /** PBI-097: Pengunjung bergabung tanpa menunggu konfirmasi. */
    public function store(Request $request, Event $event): JsonResponse
    {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            422,
            'Event tidak tersedia atau sudah berakhir.'
        );

        // firstOrCreate + unique (event_id, akun_id) mencegah data ganda.
        $anggota = KeanggotaanEvent::firstOrCreate(
            ['event_id' => $event->event_id, 'akun_id' => $request->user()->id],
            [
                'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
                'tanggal_bergabung' => now(),
                'tanggal_respons' => now(),
            ]
        );

        abort_unless($anggota->wasRecentlyCreated, 409, 'Anda sudah terdaftar pada event ini.');

        return response()->json(['message' => 'Berhasil bergabung ke event.'], 201);
    }
}
