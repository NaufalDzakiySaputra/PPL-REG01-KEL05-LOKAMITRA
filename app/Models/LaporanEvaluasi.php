<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan evaluasi event yang disusun EO setelah event ditutup (F-13 / PBI-078).
 */
class LaporanEvaluasi extends Model
{
    protected $table = 'laporan_evaluasi';

    protected $primaryKey = 'laporan_evaluasi_id';

    protected $fillable = [
        'event_id',
        'eo_id',
        'ringkasan',
        'evaluasi',
        'kendala',
        'rekomendasi',
        'tanggal_disimpan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_disimpan' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'event_id');
    }

    public function eo(): BelongsTo
    {
        return $this->belongsTo(Eo::class, 'eo_id', 'eo_id');
    }
}
