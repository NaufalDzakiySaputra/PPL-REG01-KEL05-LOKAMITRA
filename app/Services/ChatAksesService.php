<?php

namespace App\Services;

use App\Models\Eo;
use App\Models\Event;
use App\Models\GrupChat;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Satu-satunya tempat aturan kewenangan group chat event (F-08 / PBI-049).
 *
 * Peserta ruang = EO pemilik event dan anggota event berstatus "diterima".
 */
class ChatAksesService
{
    /** Status event yang ruang chat-nya masih boleh dibaca. */
    private const STATUS_BISA_DIBACA = [
        Event::STATUS_DIPUBLIKASIKAN,
        Event::STATUS_DITUTUP,
        Event::STATUS_DIARSIPKAN,
    ];

    /** Status event yang ruang chat-nya masih menerima pesan baru. */
    private const STATUS_BISA_DITULIS = [
        Event::STATUS_DIPUBLIKASIKAN,
    ];

    /** Role mitra yang ikut memakai group chat. */
    private const ROLE_MITRA = [
        User::ROLE_VENDOR,
        User::ROLE_PEMDA,
        User::ROLE_KOMUNITAS,
        User::ROLE_AKADEMISI,
        User::ROLE_MEDIA,
    ];

    /**
     * Sementara false: alur pendaftaran peserta event belum tersedia di web,
     * sehingga mitra tidak akan pernah punya keanggotaan "diterima".
     * Kembalikan ke true setelah pendaftaran event dibuat.
     *
     * Keputusan ini dipertahankan pada PBI-050, PBI-052 (Pemerintah Daerah),
     * PBI-053 (Komunitas Lokal), PBI-054 (Akademisi), dan PBI-055 (Media)
     * yang memakai group chat event yang sama.
     */
    private const WAJIB_ANGGOTA_EVENT = false;

    public function bolehMengakses(User $user, GrupChat $grup): bool
    {
        $event = $grup->event;

        if ($event === null || ! in_array($event->status_event, self::STATUS_BISA_DIBACA, true)) {
            return false;
        }

        if ($this->adalahPemilikEvent($user, $event)) {
            return true;
        }

        if (! self::WAJIB_ANGGOTA_EVENT && $this->adalahMitra($user)) {
            return true;
        }

        return KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $user->id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->exists();
    }

    /**
     * Ruang yang tidak boleh diakses dianggap tidak ada (404) supaya
     * keberadaannya tidak bocor ke pihak yang tidak berwenang.
     */
    public function pastikanBolehMengakses(User $user, GrupChat $grup): void
    {
        abort_unless(
            $this->bolehMengakses($user, $grup),
            404,
            'Ruang chat tidak ditemukan.',
        );
    }

    /** Pesan hanya bisa dikirim saat event masih dipublikasikan. */
    public function pastikanBolehMenulis(User $user, GrupChat $grup): void
    {
        $this->pastikanBolehMengakses($user, $grup);

        abort_unless(
            in_array($grup->event->status_event, self::STATUS_BISA_DITULIS, true),
            403,
            'Ruang chat pada event ini sudah ditutup.',
        );
    }

    /** Hanya EO pemilik event yang boleh membuat ruang chat. */
    public function pastikanBolehMembuat(User $user, Event $event): void
    {
        abort_unless(
            $this->adalahPemilikEvent($user, $event),
            403,
            'Hanya EO pemilik event yang dapat membuat ruang chat.',
        );
    }

    /** Hanya EO pemilik event yang boleh menghapus ruang chat. */
    public function pastikanBolehMenghapus(User $user, GrupChat $grup): void
    {
        $event = $grup->event;

        abort_unless(
            $event !== null && $this->adalahPemilikEvent($user, $event),
            403,
            'Hanya EO pemilik event yang dapat menghapus ruang chat.',
        );
    }

    public function adalahPemilikEvent(User $user, Event $event): bool
    {
        return Eo::query()
            ->where('akun_id', $user->id)
            ->whereKey($event->eo_id)
            ->exists();
    }

    /** Apakah akun termasuk salah satu role mitra group chat. */
    public function adalahMitra(User $user): bool
    {
        return in_array($user->role, self::ROLE_MITRA, true);
    }

    /**
     * Event milik EO yang masih bisa dibuatkan ruang chat.
     *
     * @return Collection<int, Event>
     */
    public function eventsBisaDikelola(User $user): Collection
    {
        $eoIds = Eo::query()->where('akun_id', $user->id)->pluck('eo_id')->all();

        if ($eoIds === []) {
            return new Collection;
        }

        return Event::query()
            ->whereIn('eo_id', $eoIds)
            ->where('status_event', Event::STATUS_DIPUBLIKASIKAN)
            ->latest('tanggal_mulai')
            ->get();
    }

    /**
     * Ruang chat yang boleh dibuka akun tersebut.
     *
     * @return Collection<int, GrupChat>
     */
    public function ruangUntuk(User $user): Collection
    {
        // Sementara: mitra melihat semua ruang karena pendaftaran event belum ada.
        if (! self::WAJIB_ANGGOTA_EVENT && $this->adalahMitra($user)) {
            return GrupChat::query()
                ->whereHas('event', fn ($query) => $query->whereIn('status_event', self::STATUS_BISA_DIBACA))
                ->with([
                    'event',
                    'pesan' => fn ($pesan) => $pesan->latest('waktu_kirim'),
                ])
                ->latest('tanggal_dibuat')
                ->get();
        }

        $eoIds = Eo::query()->where('akun_id', $user->id)->pluck('eo_id')->all();

        $eventIds = KeanggotaanEvent::query()
            ->where('akun_id', $user->id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->pluck('event_id')
            ->all();

        if ($eoIds !== []) {
            $eventIds = array_merge(
                $eventIds,
                Event::query()->whereIn('eo_id', $eoIds)->pluck('event_id')->all(),
            );
        }

        $eventIds = array_values(array_unique($eventIds));

        if ($eventIds === []) {
            return new Collection;
        }

        return GrupChat::query()
            ->whereIn('event_id', $eventIds)
            ->whereHas('event', fn ($query) => $query->whereIn('status_event', self::STATUS_BISA_DIBACA))
            ->with([
                'event',
                'pesan' => fn ($pesan) => $pesan->latest('waktu_kirim'),
            ])
            ->latest('tanggal_dibuat')
            ->get();
    }

    /**
     * Anggota event berstatus diterima, dipakai untuk pilihan anggota divisi.
     *
     * @return Collection<int, KeanggotaanEvent>
     */
    public function anggotaEvent(Event $event): Collection
    {
        return KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->with('akun')
            ->get();
    }
}
