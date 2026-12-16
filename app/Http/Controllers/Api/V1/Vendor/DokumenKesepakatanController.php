<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreDokumenKesepakatanRequest;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Services\AksesKesepakatanEventService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenKesepakatanController extends Controller
{
    /**
     * Vendor mengunggah dokumen kesepakatan
     * pada event yang kerja samanya sudah diterima.
     */
    public function store(
        StoreDokumenKesepakatanRequest $request,
        Event $event
    ): JsonResponse {
        $user = $request->user();

        $file = $request->file('file');

        $lokasi = $file->store(
            "dokumen-event/{$event->event_id}/kesepakatan/{$user->id}",
            'local'
        );

        if (! $lokasi) {
            return response()->json([
                'message' => 'Dokumen gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        $dokumen = $event->dokumen()->create([
            'pengunggah_akun_id' => $user->id,
            'nama_dokumen' => $request->validated('nama_dokumen'),
            'jenis' => DokumenEvent::JENIS_KESEPAKATAN,
            'lokasi_file' => $lokasi,
            'tanggal_upload' => now(),
        ]);

        return response()->json([
            'message' => 'Dokumen kesepakatan berhasil diunggah.',
            'data' => [
                'id' => $dokumen->dokumen_event_id,
                'nama' => $dokumen->nama_dokumen,
                'jenis' => $dokumen->jenis,
                'diunggah_pada' => $dokumen->tanggal_upload?->toIso8601String(),
                'unduh_url' => route(
                    'api.v1.vendor.events.dokumen-kesepakatan.download',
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
     * Vendor hanya dapat mengunduh dokumen
     * kesepakatan yang diunggah oleh akunnya sendiri.
     */
    public function download(
        Request $request,
        Event $event,
        DokumenEvent $dokumen,
        AksesKesepakatanEventService $akses
    ): StreamedResponse {
        $user = $request->user();

        abort_unless(
            $akses->vendorSudahDisepakati($user, $event),
            403
        );

        abort_unless(
            $dokumen->event_id === $event->event_id
                && $dokumen->pengunggah_akun_id === $user->id
                && $dokumen->jenis === DokumenEvent::JENIS_KESEPAKATAN,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($dokumen->lokasi_file),
            404
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download(
            $dokumen->lokasi_file,
            $dokumen->namaUnduhan()
        );
    }
}
