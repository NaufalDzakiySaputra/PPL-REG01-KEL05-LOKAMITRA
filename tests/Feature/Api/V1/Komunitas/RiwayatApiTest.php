<?php

namespace Tests\Feature\Api\V1\Komunitas;

use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class RiwayatApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_komunitas_melihat_diskusi_dan_tugas(): void
    {
        [$eo, , $event] = $this->buatEventForum();
        $komunitas = User::factory()->komunitas()->create();
        $this->jadikanPeserta($komunitas, $event);
        $this->buatForum($event, $eo);

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Siapkan relawan',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);
        $tugas->update(['status_tugas' => Tugas::STATUS_SELESAI]);

        $url = route('api.v1.komunitas.events.riwayat', $event->event_id);

        $this->actingAs($komunitas)->getJson($url)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($komunitas)->getJson($url.'?kategori=tugas')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_komunitas_yang_bukan_peserta_ditolak(): void
    {
        [, , $event] = $this->buatEventForum();

        $this->actingAs(User::factory()->komunitas()->create())
            ->getJson(route('api.v1.komunitas.events.riwayat', $event->event_id))
            ->assertForbidden();
    }
}
