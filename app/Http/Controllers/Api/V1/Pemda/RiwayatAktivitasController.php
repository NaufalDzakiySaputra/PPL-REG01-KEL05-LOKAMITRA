<?php

namespace App\Http\Controllers\Api\V1\Pemda;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\KeanggotaanEvent;
use App\Models\RiwayatAktivitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RiwayatAktivitasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'event_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $akunId = $request->user()->id;

        // Hanya event yang keanggotaannya sudah diterima.
        $eventIds = KeanggotaanEvent::query()
            ->where('akun_id', $akunId)
            ->where(
                'status_keanggotaan',
                KeanggotaanEvent::STATUS_DITERIMA
            )
            ->pluck('event_id');

        if (isset($filter['event_id'])) {
            abort_unless(
                $eventIds->contains((int) $filter['event_id']),
                404,
                'Riwayat aktivitas tidak ditemukan.'
            );

            $eventIds = $eventIds->filter(
                fn ($id) => (int) $id === (int) $filter['event_id']
            );
        }

        // Mengambil log aktivitas perizinan.
        $aktivitas = RiwayatAktivitas::query()
            ->with('event:event_id,nama_event')
            ->whereIn('event_id', $eventIds)
            ->where(function ($query) {
                $query
                    ->where('deskripsi', 'like', '%permohonan_izin%')
                    ->orWhere('deskripsi', 'like', '%surat_izin%');
            })
            ->where('jenis_aktivitas', '!=', 'dokumen_diunggah')
            ->orderByDesc('waktu_aktivitas')
            ->get()
            ->map(fn (RiwayatAktivitas $item) => [
                'id' => 'aktivitas-'.$item->riwayat_id,
                'event_id' => $item->event_id,
                'event' => $item->event?->nama_event,
                'jenis' => $item->jenis_aktivitas,
                'deskripsi' => $item->deskripsi,
                'waktu' => $item->waktu_aktivitas?->toIso8601String(),
            ]);

        // Mengambil catatan unggahan dokumen perizinan.
        $dokumen = DokumenEvent::query()
            ->with('event:event_id,nama_event')
            ->whereIn('event_id', $eventIds)
            ->whereIn('jenis', [
                DokumenEvent::JENIS_PERMOHONAN_IZIN,
                DokumenEvent::JENIS_SURAT_IZIN,
            ])
            ->orderByDesc('tanggal_upload')
            ->get()
            ->map(fn (DokumenEvent $item) => [
                'id' => 'dokumen-'.$item->dokumen_event_id,
                'event_id' => $item->event_id,
                'event' => $item->event?->nama_event,
                'jenis' => $item->jenis === DokumenEvent::JENIS_PERMOHONAN_IZIN
                    ? 'permohonan_izin_diunggah'
                    : 'surat_izin_diunggah',
                'deskripsi' => $item->jenis === DokumenEvent::JENIS_PERMOHONAN_IZIN
                    ? 'Berkas permohonan izin diunggah: '.$item->nama_dokumen
                    : 'Surat izin hasil pemrosesan diunggah: '.$item->nama_dokumen,
                'waktu' => $item->tanggal_upload?->toIso8601String(),
            ]);

        // Menggabungkan dan mengurutkan kedua sumber aktivitas.
        $data = $aktivitas
            ->concat($dokumen)
            ->when(
                $filter['q'] ?? null,
                fn (Collection $items, string $q) => $items->filter(
                    fn (array $item) =>
                        str_contains(mb_strtolower($item['event'] ?? ''), mb_strtolower($q))
                        || str_contains(mb_strtolower($item['jenis']), mb_strtolower($q))
                        || str_contains(mb_strtolower($item['deskripsi'] ?? ''), mb_strtolower($q))
                )
            )
            ->sortByDesc(fn (array $item) => $item['waktu'] ?? '')
            ->values();

        return response()->json([
            'data' => $data,
        ]);
    }
}