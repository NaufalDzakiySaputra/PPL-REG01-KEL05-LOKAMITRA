<?php

namespace App\Services;

use App\Models\KeanggotaanEvent;
use App\Models\Notifikasi;
use App\Models\Timeline;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Memberi tahu anggota event (keanggotaan berstatus diterima) saat EO mengubah
 * atau membatalkan agenda pada timeline (PBI-070). Pemberitahuan disimpan di
 * tabel `notifikasi`, sama seperti notifikasi verifikasi akun.
 */
class JadwalNotifikasiService
{
    public function agendaDiperbarui(Timeline $timeline): void
    {
        $perubahan = [];

        if ($timeline->wasChanged('judul_aktivitas')) {
            $lama = (string) $timeline->getOriginal('judul_aktivitas');
            $perubahan[] = "judul berubah dari \"{$lama}\" menjadi \"{$timeline->judul_aktivitas}\"";
        }

        if ($timeline->wasChanged(['waktu_mulai', 'waktu_selesai'])) {
            $sebelumnya = $this->rentang(
                $this->waktu($timeline->getOriginal('waktu_mulai')),
                $this->waktu($timeline->getOriginal('waktu_selesai')),
            );
            $sekarang = $this->rentang($timeline->waktu_mulai, $timeline->waktu_selesai);
            $perubahan[] = "waktu berubah dari {$sebelumnya} menjadi {$sekarang}";
        }

        if ($perubahan === []) {
            return;
        }

        $this->kirim(
            $timeline,
            "Jadwal event \"{$this->namaEvent($timeline)}\" diperbarui. Agenda \"{$timeline->judul_aktivitas}\": "
                .implode('; ', $perubahan).'.'
        );
    }

    public function agendaDibatalkan(Timeline $timeline): void
    {
        $this->kirim(
            $timeline,
            "Agenda \"{$timeline->judul_aktivitas}\" ({$this->rentang($timeline->waktu_mulai, $timeline->waktu_selesai)}) "
                ."pada event \"{$this->namaEvent($timeline)}\" dibatalkan oleh penyelenggara."
        );
    }

    private function kirim(Timeline $timeline, string $isi): void
    {
        $penerima = KeanggotaanEvent::query()
            ->where('event_id', $timeline->event_id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->pluck('akun_id');

        foreach ($penerima as $akunId) {
            Notifikasi::create([
                'akun_id' => $akunId,
                'isi_notifikasi' => $isi,
                'waktu_dibuat' => now(),
                'status_baca' => 'belum_dibaca',
            ]);
        }
    }

    private function namaEvent(Timeline $timeline): string
    {
        return (string) ($timeline->event?->nama_event ?? 'Event');
    }

    private function waktu(mixed $nilai): ?CarbonInterface
    {
        return $nilai === null ? null : Carbon::parse($nilai);
    }

    // Contoh: "14 Des 2026 08:00 - 09:30" atau "14 Des 2026 08:00".
    private function rentang(?CarbonInterface $mulai, ?CarbonInterface $selesai): string
    {
        if ($mulai === null) {
            return '-';
        }

        $awal = $mulai->copy()->locale('id')->translatedFormat('d M Y H:i');

        if ($selesai === null) {
            return $awal;
        }

        return $mulai->isSameDay($selesai)
            ? $awal.' - '.$selesai->format('H:i')
            : $awal.' - '.$selesai->copy()->locale('id')->translatedFormat('d M Y H:i');
    }
}
