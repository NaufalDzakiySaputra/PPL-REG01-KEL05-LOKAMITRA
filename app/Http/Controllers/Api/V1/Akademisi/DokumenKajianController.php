<?php

namespace App\Http\Controllers\Api\V1\Akademisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademisi\StoreKajianAkademisiRequest;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Services\ForumAksesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DokumenKajianController extends Controller
{
    /**
     * Akademisi mengunggah data atau kajian pendukung event.
     */
    public function store(
        StoreKajianAkademisiRequest $request,
        Event $event
    ): JsonResponse {
        $user = $request->user();
        $file = $request->file('file');

        $lokasi = $file->store(
            "dokumen-event/{$event->event_id}/kajian-akademisi/{$user->id}",
            'local'
        );

        if (! $lokasi) {
            return response()->json([
                'message' => 'Dokumen gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        try {
            $dokumen = $event->dokumen()->create([
                'pengunggah_akun_id' => $user->id,
                'nama_dokumen' => $request->validated('nama_dokumen'),
                'jenis' => DokumenEvent::JENIS_KAJIAN,
                'lokasi_file' => $lokasi,
                'tanggal_upload' => now(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($lokasi);

            throw $exception;
        }

        return response()->json([
            'message' => 'Data atau kajian berhasil diunggah.',
            'data' => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'jenis' => $dokumen->jenis,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'pengunggah' => $user->name,
                'unduh_url' => route(
                    'api.v1.events.dokumen-kajian.download',
                    [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ],
                    false
                ),
            ],
        ], 201);
    }

    /**
     * EO pemilik dan stakeholder yang tergabung pada event
     * dapat mengunduh kajian Akademisi.
     */
    public function download(
        Request $request,
        Event $event,
        DokumenEvent $dokumen,
        ForumAksesService $akses
    ): StreamedResponse {
        $user = $request->user();

        $akses->pastikanBolehMengakses($user, $event);

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->jenis === DokumenEvent::JENIS_KAJIAN,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404,
            'Berkas kajian tidak ditemukan.'
        );

        return Storage::disk('local')->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }
}
