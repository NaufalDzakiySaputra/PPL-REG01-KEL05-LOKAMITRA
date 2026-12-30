<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\PermintaanKerjaSama;
use App\Services\AksesKesepakatanEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatKerjaSamaController extends Controller
{
    /** PBI-082: riwayat dokumen dan keputusan milik vendor pada satu event. */
    public function index(
        Request $request,
        Event $event,
        AksesKesepakatanEventService $akses
    ): JsonResponse {
        $vendor = $request->user();

        abort_unless(
            $akses->vendorTerlibat($vendor, $event),
            403,
            'Anda tidak terlibat pada event ini.'
        );

        $riwayat = collect();

        $permintaan = PermintaanKerjaSama::query()
            ->where('event_id', $event->event_id)
            ->where('stakeholder_akun_id', $vendor->id)
            ->get();

        foreach ($permintaan as $item) {
            $riwayat->push([
                'id' => "ajakan-{$item->id}",
                'kategori' => 'keputusan',
                'aktivitas' => 'Ajakan kerja sama diterima dari EO',
                'status' => null,
                'keterangan' => $item->pesan,
                'waktu' => $item->created_at->toIso8601String(),
                'unduh_url' => null,
            ]);

            if ($item->sudahDiputuskan()) {
                $riwayat->push([
                    'id' => "keputusan-{$item->id}",
                    'kategori' => 'keputusan',
                    'aktivitas' => 'Keputusan atas ajakan kerja sama',
                    'status' => $item->status,
                    'keterangan' => $item->catatan_respons,
                    'waktu' => ($item->tanggal_respons ?? $item->updated_at)->toIso8601String(),
                    'unduh_url' => null,
                ]);
            }
        }

        // Keanggotaan hanya dipakai bila tidak ada ajakan, agar tidak dobel.
        if ($permintaan->isEmpty()) {
            $anggota = KeanggotaanEvent::query()
                ->where('event_id', $event->event_id)
                ->where('akun_id', $vendor->id)
                ->first();

            if ($anggota) {
                $riwayat->push([
                    'id' => "anggota-{$anggota->keanggotaan_id}",
                    'kategori' => 'keputusan',
                    'aktivitas' => 'Keanggotaan event',
                    'status' => $anggota->status_keanggotaan,
                    'keterangan' => $anggota->pesan_pengajuan,
                    'waktu' => ($anggota->tanggal_respons
                        ?? $anggota->tanggal_bergabung
                        ?? $anggota->created_at)->toIso8601String(),
                    'unduh_url' => null,
                ]);
            }
        }

        $dokumen = $event->dokumen()
            ->where('jenis', DokumenEvent::JENIS_KESEPAKATAN)
            ->where('pengunggah_akun_id', $vendor->id)
            ->get();

        // Unduhan mengikuti aturan PBI-058: kerja sama harus sudah diterima.
        $bolehUnduh = $akses->vendorSudahDisepakati($vendor, $event);

        foreach ($dokumen as $file) {
            $riwayat->push([
                'id' => "dokumen-{$file->dokumen_event_id}",
                'kategori' => 'dokumen',
                'aktivitas' => 'Mengunggah dokumen kesepakatan',
                'status' => null,
                'keterangan' => $file->nama_dokumen,
                'waktu' => $file->tanggal_upload->toIso8601String(),
                'unduh_url' => $bolehUnduh
                    ? route('api.v1.vendor.events.dokumen-kesepakatan.download', [
                        $event->event_id,
                        $file->dokumen_event_id,
                    ], false)
                    : null,
            ]);
        }

        return response()->json([
            'data' => $riwayat->sortBy('waktu')->values(),
        ]);
    }
}
