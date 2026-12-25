<?php

namespace App\Services;

use App\Models\Eo;
use App\Models\KeanggotaanEvent;
use App\Models\Notifikasi;
use App\Models\PermintaanKerjaSama;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan vendor atas ajakan kerja sama dari EO (F-08 / PBI-051).
 *
 * Satu keputusan mengubah tiga hal sekaligus dalam satu transaksi:
 * status ajakan, keanggotaan_event, dan notifikasi untuk EO.
 */
class KeputusanKerjaSamaService
{
    public const TERIMA = 'terima';

    public const TOLAK = 'tolak';

    /**
     * @return array{0: PermintaanKerjaSama, 1: KeanggotaanEvent}
     */
    public function putuskan(
        User $vendor,
        PermintaanKerjaSama $permintaan,
        string $keputusan,
        ?string $catatan = null,
    ): array {
        abort_if(
            $permintaan->stakeholder_akun_id !== $vendor->id,
            403,
            'Ajakan kerja sama ini bukan untuk Anda.',
        );

        abort_if(
            $permintaan->sudahDiputuskan(),
            422,
            'Ajakan kerja sama ini sudah diputuskan.',
        );

        $diterima = $keputusan === self::TERIMA;
        $sekarang = now();

        return DB::transaction(function () use ($permintaan, $vendor, $diterima, $catatan, $sekarang) {
            $permintaan->update([
                'status' => $diterima
                    ? PermintaanKerjaSama::STATUS_DITERIMA
                    : PermintaanKerjaSama::STATUS_DITOLAK,
                'tanggal_respons' => $sekarang,
                'catatan_respons' => $catatan,
            ]);

            $keanggotaan = $this->perbaruiKeanggotaan($permintaan, $vendor, $diterima, $sekarang);

            $this->catat($permintaan, $vendor, $diterima, $catatan);

            return [$permintaan, $keanggotaan];
        });
    }

    private function perbaruiKeanggotaan(
        PermintaanKerjaSama $permintaan,
        User $vendor,
        bool $diterima,
        CarbonInterface $sekarang,
    ): KeanggotaanEvent {
        $keanggotaan = KeanggotaanEvent::query()
            ->firstOrNew([
                'event_id' => $permintaan->event_id,
                'akun_id' => $vendor->id,
            ]);

        if ($diterima) {
            $keanggotaan->fill([
                'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
                'tanggal_bergabung' => $keanggotaan->tanggal_bergabung ?? $sekarang,
                'tanggal_respons' => $sekarang,
                'pesan_pengajuan' => $permintaan->pesan,
            ]);
        } elseif ($keanggotaan->status_keanggotaan !== KeanggotaanEvent::STATUS_DITERIMA) {
            // Penolakan tidak boleh menurunkan keanggotaan yang sudah diterima.
            $keanggotaan->fill([
                'status_keanggotaan' => KeanggotaanEvent::STATUS_DITOLAK,
                'tanggal_respons' => $sekarang,
            ]);
        }

        $keanggotaan->save();

        return $keanggotaan;
    }

    private function catat(
        PermintaanKerjaSama $permintaan,
        User $vendor,
        bool $diterima,
        ?string $catatan,
    ): void {
        $event = $permintaan->event;
        $eo = $event ? Eo::query()->find($event->eo_id) : null;

        if ($eo === null) {
            return;
        }

        $namaEvent = $event->nama_event;
        $status = $diterima ? 'menerima' : 'menolak';

        Notifikasi::create([
            'akun_id' => $eo->akun_id,
            'isi_notifikasi' => "Vendor {$vendor->name} {$status} ajakan kerja sama untuk event \"{$namaEvent}\"."
                .($catatan ? " Catatan: {$catatan}" : ''),
            'waktu_dibuat' => now(),
            'status_baca' => 'belum_dibaca',
        ]);

        RiwayatAktivitas::create([
            'akun_id' => $vendor->id,
            'jenis_aktivitas' => $diterima ? 'kerja_sama_diterima' : 'kerja_sama_ditolak',
            'deskripsi' => "{$vendor->name} {$status} ajakan kerja sama event \"{$namaEvent}\".",
            'waktu_aktivitas' => now(),
            'event_id' => $permintaan->event_id,
        ]);
    }
}
