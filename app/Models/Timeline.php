<?php

namespace App\Models;

use App\Observers\TimelineObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([TimelineObserver::class])]
class Timeline extends Model
{
    protected $table = 'timeline';

    protected $primaryKey = 'timeline_id';

    protected $fillable = [
        'event_id',
        'judul_aktivitas',
        'deskripsi',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'event_id');
    }
}
