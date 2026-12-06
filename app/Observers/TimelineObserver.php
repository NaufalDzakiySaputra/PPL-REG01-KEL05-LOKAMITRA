<?php

namespace App\Observers;

use App\Models\Timeline;
use App\Services\JadwalNotifikasiService;

/**
 * Memicu pemberitahuan ke anggota event ketika agenda timeline diubah atau
 * dihapus (PBI-070). Dipasang lewat atribut ObservedBy pada model Timeline.
 */
class TimelineObserver
{
    public function __construct(private readonly JadwalNotifikasiService $notifikasi) {}

    public function updated(Timeline $timeline): void
    {
        $this->notifikasi->agendaDiperbarui($timeline);
    }

    public function deleted(Timeline $timeline): void
    {
        $this->notifikasi->agendaDibatalkan($timeline);
    }
}
