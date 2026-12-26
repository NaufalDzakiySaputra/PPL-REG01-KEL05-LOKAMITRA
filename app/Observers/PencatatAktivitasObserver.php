<?php

namespace App\Observers;

use App\Models\DokumenEvent;
use App\Models\Forum;
use App\Models\LampiranForum;
use App\Models\PermintaanKerjaSama;
use App\Models\PesanForum;
use App\Models\RiwayatAktivitas;
use App\Models\Tugas;
use Illuminate\Database\Eloquent\Model;

class PencatatAktivitasObserver
{
    public function created(Model $model): void
    {
        match (true) {
            $model instanceof Forum => $this->catat(
                $model->pembuat_akun_id ?? auth()->id(), $model->event_id,
                'diskusi_topik_dibuat', "Membuat topik diskusi \"{$model->judul}\"."
            ),
            $model instanceof PesanForum => $this->catat(
                $model->pengirim_akun_id, $model->forum?->event_id,
                'diskusi_pesan_dikirim', "Mengirim pesan pada topik \"{$model->forum?->judul}\"."
            ),
            $model instanceof LampiranForum => $this->catat(
                $model->pengunggah_akun_id, $model->pesan?->forum?->event_id,
                'diskusi_lampiran_diunggah', "Mengunggah lampiran \"{$model->nama_file}\"."
            ),
            $model instanceof DokumenEvent => $this->catat(
                $model->pengunggah_akun_id, $model->event_id,
                'dokumen_diunggah', "Mengunggah dokumen \"{$model->nama_dokumen}\" ({$model->jenis})."
            ),
            $model instanceof PermintaanKerjaSama => $this->catat(
                auth()->id(), $model->event_id,
                'kerja_sama_diajukan', "Mengirim ajakan kerja sama kepada {$model->stakeholder?->name}."
            ),
            default => null,
        };
    }

    public function updated(Model $model): void
    {
        if ($model instanceof DokumenEvent && $model->wasChanged(['nama_dokumen', 'jenis', 'lokasi_file'])) {
            $this->catat(
                auth()->id(), $model->event_id,
                'dokumen_diperbarui', "Memperbarui dokumen \"{$model->nama_dokumen}\"."
            );
        }
                if ($model instanceof Tugas && $model->wasChanged('status_tugas')) {
            $status = str_replace('_', ' ', $model->status_tugas);

            $this->catat(
                $model->penerima_akun_id, $model->event_id,
                'tugas_status_diperbarui',
                "Status tugas \"{$model->judul}\" menjadi {$status}."
            );
        }
    }

    private function catat(?int $akunId, ?int $eventId, string $jenis, string $deskripsi): void
    {
        if ($akunId === null) {
            return;
        }

        RiwayatAktivitas::create([
            'akun_id' => $akunId,
            'event_id' => $eventId,
            'jenis_aktivitas' => $jenis,
            'deskripsi' => $deskripsi,
            'waktu_aktivitas' => now(),
        ]);
    }
}