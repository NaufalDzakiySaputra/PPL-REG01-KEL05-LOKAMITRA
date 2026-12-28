<?php

namespace App\Http\Controllers\Api\V1\Eo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eo\StoreLaporanEvaluasiRequest;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Laporan evaluasi event untuk EO (F-13 / PBI-078).
 * Laporan hanya dapat disusun untuk event yang sudah ditutup.
 */
class LaporanEvaluasiController extends Controller
{
    public function show(Request $request, Event $event): JsonResponse
    {
        $this->pastikanPemilik($request, $event);

        $laporan = $event->laporanEvaluasi;

        return response()->json([
            'data' => $laporan ? $this->format($laporan) : null,
        ]);
    }

    public function store(
        StoreLaporanEvaluasiRequest $request,
        Event $event
    ): JsonResponse {
        $this->pastikanPemilik($request, $event);

        if ($event->status_event !== Event::STATUS_DITUTUP) {
            return response()->json([
                'message' => 'Laporan evaluasi hanya dapat disusun untuk event yang sudah ditutup.',
            ], 422);
        }

        try {
            $laporan = DB::transaction(function () use ($request, $event): LaporanEvaluasi {
                $data = $request->validated();

                return LaporanEvaluasi::updateOrCreate(
                    ['event_id' => $event->event_id],
                    [
                        'eo_id' => $event->eo_id,
                        'ringkasan' => $data['ringkasan'],
                        'evaluasi' => $data['evaluasi'],
                        'kendala' => $data['kendala'] ?? null,
                        'rekomendasi' => $data['rekomendasi'] ?? null,
                        'tanggal_disimpan' => now(),
                    ],
                );
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Laporan evaluasi gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        return response()->json([
            'message' => 'Laporan evaluasi berhasil disimpan.',
            'data' => $this->format($laporan),
        ], $laporan->wasRecentlyCreated ? 201 : 200);
    }

    private function pastikanPemilik(Request $request, Event $event): void
    {
        $eo = $request->user()?->eo;
        $eoId = $eo?->eo_id ?? $eo?->id;

        abort_unless($event->eo_id === $eoId, 403, 'Anda bukan pemilik event ini.');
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
        ];
    }
}
