<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Divisi penyelenggaraan sebuah event (F-08 / PBI-049). Setiap divisi punya
 * ruang chat sendiri dan daftar anggota yang boleh membukanya.
 */
class DivisiEvent extends Model
{
    protected $table = 'divisi_event';

    protected $primaryKey = 'divisi_event_id';

    protected $fillable = [
        'event_id',
        'nama_divisi',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'event_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'anggota_divisi',
            'divisi_event_id',
            'akun_id',
        )->withTimestamps();
    }

    public function grupChat(): HasMany
    {
        return $this->hasMany(GrupChat::class, 'divisi_event_id', 'divisi_event_id');
    }
}
