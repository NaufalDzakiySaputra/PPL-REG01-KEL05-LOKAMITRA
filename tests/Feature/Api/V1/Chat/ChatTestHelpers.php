<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\DivisiEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\GrupChat;
use App\Models\KeanggotaanEvent;
use App\Models\User;

trait ChatTestHelpers
{
    /** @return array{0: User, 1: Eo, 2: Event} */
    private function buatEventChat(
        string $status = Event::STATUS_DIPUBLIKASIKAN,
        string $nama = 'Event Chat Uji',
        ?User $akunEo = null,
    ): array {
        $akunEo ??= User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Chat Uji',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'deskripsi' => 'Event untuk menguji group chat.',
            'lokasi' => 'Purwokerto',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'status_event' => $status,
        ]);

        return [$akunEo, $eo, $event];
    }

    private function jadikanPeserta(
        User $user,
        Event $event,
        string $status = KeanggotaanEvent::STATUS_DITERIMA,
    ): KeanggotaanEvent {
        return KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $user->id,
            'status_keanggotaan' => $status,
            'tanggal_bergabung' => now(),
            'tanggal_respons' => now(),
        ]);
    }

    private function buatRuangEvent(Event $event, string $nama = 'Ruang Event'): GrupChat
    {
        return GrupChat::create([
            'event_id' => $event->event_id,
            'divisi_event_id' => null,
            'nama_grup' => $nama,
            'tanggal_dibuat' => now(),
        ]);
    }

    /** @return array{0: DivisiEvent, 1: GrupChat} */
    private function buatRuangDivisi(
        Event $event,
        string $namaDivisi,
        array $anggota = [],
        string $namaRuang = 'Ruang Divisi',
    ): array {
        $divisi = DivisiEvent::create([
            'event_id' => $event->event_id,
            'nama_divisi' => $namaDivisi,
        ]);

        if ($anggota !== []) {
            $divisi->anggota()->sync(
                array_map(fn (User $user) => $user->id, $anggota),
            );
        }

        $grup = GrupChat::create([
            'event_id' => $event->event_id,
            'divisi_event_id' => $divisi->divisi_event_id,
            'nama_grup' => $namaRuang,
            'tanggal_dibuat' => now(),
        ]);

        return [$divisi, $grup];
    }
}
