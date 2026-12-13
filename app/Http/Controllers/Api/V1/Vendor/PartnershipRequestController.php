<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Http\Controllers\Controller;
use App\Models\PermintaanKerjaSama;
use App\Services\KeputusanKerjaSamaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ajakan kerja sama yang diterima vendor (F-08 / PBI-051).
 *
 * Vendor melihat ajakan masuk lalu menerima atau menolaknya setelah
 * negosiasi. Seluruh perubahan status ditangani KeputusanKerjaSamaService.
 */
class PartnershipRequestController extends Controller
{
    public function __construct(
        private readonly KeputusanKerjaSamaService $keputusan
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'semua');

        $permintaan = PermintaanKerjaSama::query()
            ->with('event:event_id,nama_event,lokasi,tanggal_mulai,tanggal_selesai')
            ->where('stakeholder_akun_id', $request->user()->id)
            ->when(
                in_array($status, [PermintaanKerjaSama::STATUS_MENUNGGU, PermintaanKerjaSama::STATUS_DITERIMA, PermintaanKerjaSama::STATUS_DITOLAK], true),
                fn ($query) => $query->where('status', $status),
            )
            ->latest()
            ->get()
            ->map(fn (PermintaanKerjaSama $p) => [
                'id' => $p->id,
                'event' => $p->event ? [
                    'id' => $p->event->event_id,
                    'nama' => $p->event->nama_event,
                    'lokasi' => $p->event->lokasi,
                ] : null,
                'pesan' => $p->pesan,
                'status' => $p->status,
                'tanggal_respons' => $p->tanggal_respons?->toIso8601String(),
                'catatan_respons' => $p->catatan_respons,
            ]);

        return response()->json(['data' => $permintaan]);
    }

    public function keputusan(
        Request $request,
        PermintaanKerjaSama $permintaan,
    ): JsonResponse {
        $data = $request->validate([
            'keputusan' => ['required', 'in:'.KeputusanKerjaSamaService::TERIMA.','.KeputusanKerjaSamaService::TOLAK],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        [$permintaan, $keanggotaan] = $this->keputusan->putuskan(
            $request->user(),
            $permintaan,
            $data['keputusan'],
            $data['catatan'] ?? null,
        );

        return response()->json([
            'message' => $data['keputusan'] === KeputusanKerjaSamaService::TERIMA
                ? 'Ajakan kerja sama diterima.'
                : 'Ajakan kerja sama ditolak.',
            'data' => [
                'id' => $permintaan->id,
                'status' => $permintaan->status,
                'tanggal_respons' => $permintaan->tanggal_respons?->toIso8601String(),
                'catatan_respons' => $permintaan->catatan_respons,
                'keanggotaan' => [
                    'event_id' => $keanggotaan->event_id,
                    'status' => $keanggotaan->status_keanggotaan,
                    'tanggal_bergabung' => $keanggotaan->tanggal_bergabung?->toIso8601String(),
                ],
            ],
        ]);
    }
}
