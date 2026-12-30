<?php

namespace Tests\Feature\Api\V1\Vendor;

use App\Models\PermintaanKerjaSama;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class RiwayatKerjaSamaApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_vendor_melihat_riwayat_keputusannya(): void
    {
        [, , $event] = $this->buatEventForum();
        $vendor = User::factory()->vendor()->create();

        PermintaanKerjaSama::create([
            'event_id' => $event->event_id,
            'stakeholder_akun_id' => $vendor->id,
            'status' => PermintaanKerjaSama::STATUS_DITOLAK,
            'tanggal_respons' => now()->addMinute(),
            'catatan_respons' => 'Jadwal bentrok.',
        ]);

        $this->actingAs($vendor)
            ->getJson(route('api.v1.vendor.events.riwayat-kerja-sama', $event->event_id))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.status', 'ditolak')
            ->assertJsonPath('data.1.keterangan', 'Jadwal bentrok.');
    }

    public function test_vendor_yang_tidak_terlibat_ditolak(): void
    {
        [, , $event] = $this->buatEventForum();

        $this->actingAs(User::factory()->vendor()->create())
            ->getJson(route('api.v1.vendor.events.riwayat-kerja-sama', $event->event_id))
            ->assertForbidden();
    }
}
