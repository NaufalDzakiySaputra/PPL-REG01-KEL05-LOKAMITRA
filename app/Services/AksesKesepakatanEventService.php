<?php

namespace App\Services;

use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\PermintaanKerjaSama;
use App\Models\User;

class AksesKesepakatanEventService
{
    /**
     * Memastikan Vendor benar-benar mempunyai kerja sama
     * yang sudah diterima pada event terkait.
     */
    public function vendorSudahDisepakati(
        User $vendor,
        Event $event
    ): bool {
        if ($vendor->role !== User::ROLE_VENDOR) {
            return false;
        }

        // Periksa keputusan ajakan kerja sama.
        $permintaanDiterima = PermintaanKerjaSama::query()
            ->where('event_id', $event->event_id)
            ->where('stakeholder_akun_id', $vendor->id)
            ->where(
                'status',
                PermintaanKerjaSama::STATUS_DITERIMA
            )
            ->exists();

        if (! $permintaanDiterima) {
            return false;
        }

        // Pastikan keanggotaan event juga sudah diterima.
        return KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $vendor->id)
            ->where(
                'status_keanggotaan',
                KeanggotaanEvent::STATUS_DITERIMA
            )
            ->exists();
    }

    public function vendorTerlibat(User $vendor, Event $event): bool
    {
        if ($vendor->role !== User::ROLE_VENDOR) {
            return false;
        }

        return PermintaanKerjaSama::query()
            ->where('event_id', $event->event_id)
            ->where('stakeholder_akun_id', $vendor->id)
            ->exists()
            || KeanggotaanEvent::query()
                ->where('event_id', $event->event_id)
                ->where('akun_id', $vendor->id)
                ->exists();
    }
}
