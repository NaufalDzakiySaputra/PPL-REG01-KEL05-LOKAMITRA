<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk rundown untuk tampilan timeline/kalender. Waktu dikirim tanpa zona
 * waktu ("2026-12-10T08:00") sehingga tampil persis seperti yang diisi EO,
 * tidak bergeser oleh zona waktu browser. Dipakai ulang oleh halaman jadwal
 * peran mitra (PBI-069 dan seterusnya).
 */
class JadwalRundownResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->timeline_id,
            'judul' => $this->judul_aktivitas,
            'deskripsi' => $this->deskripsi,
            'mulai' => $this->waktu_mulai?->format('Y-m-d\TH:i'),
            'selesai' => $this->waktu_selesai?->format('Y-m-d\TH:i'),
            // Terisi hanya bila agenda pernah diubah setelah dibuat (PBI-070).
            'diperbarui' => $this->updated_at && $this->created_at && $this->updated_at->gt($this->created_at)
                ? $this->updated_at->format('Y-m-d\TH:i')
                : null,
        ];
    }
}
