<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LaporanAktivitasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API laporan aktivitas keseluruhan platform untuk Pengelola Platform
 * (Admin) pada F-13 / PBI-080.
 */
class LaporanAktivitasController extends Controller
{
    public function index(
        Request $request,
        LaporanAktivitasService $laporan
    ): JsonResponse {
        abort_if(
            $request->user()?->role !== User::ROLE_ADMIN,
            403,
            'Laporan aktivitas keseluruhan hanya dapat diakses oleh Pengelola Platform.'
        );

        abort_if(
            $request->user()->admin === null,
            403,
            'Profil Admin tidak ditemukan.'
        );

        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'jenis' => ['nullable', 'string', 'max:100'],
            'event_id' => ['nullable', 'integer', Rule::exists('event', 'event_id')],
            'status_event' => ['nullable', Rule::in(LaporanAktivitasService::STATUS_EVENT)],
            'urutan' => ['nullable', Rule::in(LaporanAktivitasService::URUTAN)],
            'arah' => ['nullable', Rule::in(LaporanAktivitasService::ARAH)],
            'page' => ['nullable', 'integer', 'min:1'],
            'laporan_page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'dari.date' => 'Tanggal mulai filter harus berupa tanggal yang valid.',
            'sampai.date' => 'Tanggal akhir filter harus berupa tanggal yang valid.',
            'jenis.string' => 'Jenis aktivitas harus berupa teks.',
            'jenis.max' => 'Jenis aktivitas maksimal 100 karakter.',
            'event_id.integer' => 'ID event harus berupa angka.',
            'event_id.exists' => 'Event yang dipilih tidak ditemukan.',
            'status_event.in' => 'Status event yang dipilih tidak dikenal.',
            'urutan.in' => 'Kolom urutan harus salah satu dari: waktu, event, jenis, pelaku.',
            'arah.in' => 'Arah urutan harus asc atau desc.',
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal 1.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ]);

        // Pastikan rentang waktu tidak terbalik.
        if (
            ! empty($filter['dari'])
            && ! empty($filter['sampai'])
            && $filter['sampai'] < $filter['dari']
        ) {
            return response()->json([
                'message' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
                'errors' => [
                    'sampai' => [
                        'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
                    ],
                ],
            ], 422);
        }

        return response()->json($laporan->laporan($filter));
    }
}
