<?php

namespace App\Http\Controllers\Api\V1\Pemda;

use App\Http\Controllers\Controller;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    /**
     * Pemda memperbarui status tugas yang diberikan kepadanya.
     */
    public function updateStatus(Request $request, Tugas $tugas): JsonResponse
    {
        $pemda = $request->user();

        // Pemda hanya boleh mengubah tugas miliknya sendiri.
        abort_unless(
            $tugas->penerima_akun_id === $pemda->id,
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
            'message' => 'Status tugas berhasil diperbarui.',
            'data' => [
                'id' => $tugas->tugas_id,
                'status_tugas' => $tugas->status_tugas,
            ],
        ]);
    }
}
