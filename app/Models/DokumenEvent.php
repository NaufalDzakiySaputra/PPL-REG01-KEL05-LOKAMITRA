<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenEvent extends Model
{
    public const JENIS_LAYOUT = 'layout';

    public const JENIS_DOKUMEN = 'dokumen';

    public const JENIS_PERMOHONAN_IZIN = 'permohonan_izin';

    public const JENIS_SURAT_IZIN = 'surat_izin';

    public const JENIS_KESEPAKATAN = 'kesepakatan';

    public const JENIS_KAJIAN = 'kajian_akademisi';

    public const JENIS_MATERI_PROMOSI = 'materi_promosi';

    public const DAFTAR_JENIS = [
        self::JENIS_LAYOUT,
        self::JENIS_DOKUMEN,
        self::JENIS_PERMOHONAN_IZIN,
        self::JENIS_SURAT_IZIN,
        self::JENIS_KESEPAKATAN,
        self::JENIS_KAJIAN,
        self::JENIS_MATERI_PROMOSI,
    ];

    public const DAFTAR_JENIS_PUBLIK = [
        self::JENIS_LAYOUT,
        self::JENIS_DOKUMEN,
    ];

    protected $table = 'dokumen_event';

    protected $primaryKey = 'dokumen_event_id';

    protected $fillable = [
        'event_id',
        'pengunggah_akun_id',
        'nama_dokumen',
        'jenis',
        'lokasi_file',
        'tanggal_upload',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_upload' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(
            Event::class,
            'event_id',
            'event_id'
        );
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'pengunggah_akun_id'
        );
    }

    public function scopeKajianAkademisiSah(Builder $query, int $eventId): Builder
    {
        return $query
            ->where('jenis', self::JENIS_KAJIAN)
            ->whereHas('pengunggah', function (Builder $pengunggah) use ($eventId): void {
                $pengunggah->where('role', User::ROLE_AKADEMISI)
                    ->whereHas('keanggotaanEvent', function (Builder $anggota) use ($eventId): void {
                        $anggota
                            ->where('event_id', $eventId)
                            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA);
                    });
            });
    }

    public function scopeMateriPromosiEvent(Builder $query): Builder
    {
        return $query
            ->where('jenis', self::JENIS_MATERI_PROMOSI)
            ->orderByDesc('tanggal_upload');
    }

    public function namaUnduhan(): string
    {
        $nama = trim(str_replace(['/', '\\'], '-', (string) $this->nama_dokumen));
        $nama = $nama !== '' ? $nama : 'dokumen';

        $ekstensi = pathinfo((string) $this->lokasi_file, PATHINFO_EXTENSION);

        if ($ekstensi !== '' && ! str_ends_with(strtolower($nama), '.'.strtolower($ekstensi))) {
            return "{$nama}.{$ekstensi}";
        }

        return $nama;
    }
}
