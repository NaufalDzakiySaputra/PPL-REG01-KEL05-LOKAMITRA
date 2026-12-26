<?php

namespace App\Http\Controllers\Api\V1\Media;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\User;
use App\Models\RiwayatAktivitas;
use App\Services\ForumAksesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MateriPromosiController extends Controller
{
    public function download(
        Request $request,
        Event $event,
        DokumenEvent $dokumen,
        ForumAksesService $akses
    ): StreamedResponse {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $user->role === User::ROLE_MEDIA,
            403
        );

        $akses->pastikanBolehMengakses($user, $event);

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_MATERI_PROMOSI,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404,
            'Berkas materi promosi tidak ditemukan.'
        );

        RiwayatAktivitas::create([
            'akun_id' => $user->id,
            'event_id' => $event->event_id,
            'jenis_aktivitas' => 'materi_diunduh',
            'deskripsi' => "Mengunduh materi \"{$dokumen->nama_dokumen}\".",
            'waktu_aktivitas' => now(),
        ]);

        return Storage::disk('local')->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }
}
