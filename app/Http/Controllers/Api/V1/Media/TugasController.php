<?php

namespace App\Http\Controllers\Api\V1\Media;

use App\Http\Controllers\Controller;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    /**
     * PBI-067: Media memperbarui progres tugas publikasi.
     */
    public function updateStatus(Request $request, Tugas $tugas): JsonResponse
    {
        $media = $request->user();

        abort_unless(
            $tugas->penerima_akun_id === $media->id,
            403,
            'Anda tidak memiliki akses untuk mengubah tugas ini.'
        );

        $validated = $request->validate([
            'status_tugas' => [
                'required',
                'string',
                Rule::in([
                    Tugas::STATUS_BELUM,
                    Tugas::STATUS_BERJALAN,
                    Tugas::STATUS_SELESAI,
                ]),
            ],
        ]);

        $tugas->update([
            'status_tugas' => $validated['status_tugas'],
        ]);

        return response()->json([
            'message' => 'Progres publikasi berhasil diperbarui.',
            'data' => [
                'id' => $tugas->tugas_id,
                'status_tugas' => $tugas->status_tugas,
            ],
        ]);
    }
}
