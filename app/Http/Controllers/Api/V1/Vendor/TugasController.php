<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    /**
     * Vendor memperbarui status tugas yang diberikan kepadanya.
     */
    public function updateStatus(Request $request, Tugas $tugas): JsonResponse
    {
        $vendor = $request->user();

        // Vendor hanya boleh mengubah tugas miliknya sendiri.
        abort_unless(
            $tugas->penerima_akun_id === $vendor->id,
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
