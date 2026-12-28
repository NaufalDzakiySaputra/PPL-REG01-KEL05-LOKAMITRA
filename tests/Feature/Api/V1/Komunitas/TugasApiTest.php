<?php

namespace Tests\Feature\Api\V1\Komunitas;

use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class TugasApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_komunitas_berhasil_memperbarui_status_tugas_miliknya(): void
    {
        [, , $event] = $this->buatEventForum();

        $komunitas = User::factory()->komunitas()->create();
        $this->jadikanPeserta($komunitas, $event);

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Menyiapkan relawan',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $url = route('api.v1.komunitas.tugas.status.update', $tugas->tugas_id);

        $this->actingAs($komunitas)
            ->patchJson($url, [
                'status_tugas' => Tugas::STATUS_BERJALAN,
            ])
            ->assertOk()
            ->assertJsonPath('data.status_tugas', Tugas::STATUS_BERJALAN);

        $this->assertDatabaseHas('tugas', [
            'tugas_id' => $tugas->tugas_id,
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ]);
    }

    public function test_komunitas_tidak_bisa_memperbarui_tugas_milik_akun_lain(): void
    {
        [, , $event] = $this->buatEventForum();

        $pemilikTugas = User::factory()->komunitas()->create();
        $komunitasLain = User::factory()->komunitas()->create();

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $pemilikTugas->id,
            'judul' => 'Menyiapkan relawan',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $url = route('api.v1.komunitas.tugas.status.update', $tugas->tugas_id);

        $this->actingAs($komunitasLain)
            ->patchJson($url, [
                'status_tugas' => Tugas::STATUS_SELESAI,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tugas', [
            'tugas_id' => $tugas->tugas_id,
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);
    }
}
