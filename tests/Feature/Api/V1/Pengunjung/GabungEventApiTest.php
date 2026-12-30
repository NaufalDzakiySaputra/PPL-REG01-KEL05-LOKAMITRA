<?php

namespace Tests\Feature\Api\V1\Pengunjung;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class GabungEventApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_pengunjung_bergabung_sekali_saja(): void
    {
        [, , $event] = $this->buatEventForum();
        $pengunjung = User::factory()->pengunjung()->create();
        $url = route('api.v1.pengunjung.events.bergabung', $event->event_id);

        $this->actingAs($pengunjung)->postJson($url)->assertCreated();
        $this->actingAs($pengunjung)->postJson($url)->assertStatus(409);

        $this->assertDatabaseCount('keanggotaan_event', 1);
        $this->assertSame(0, $event->keanggotaan()->stakeholder()->count());
    }

    public function test_selain_pengunjung_ditolak(): void
    {
        [$eo, , $event] = $this->buatEventForum();

        $this->actingAs($eo)
            ->postJson(route('api.v1.pengunjung.events.bergabung', $event->event_id))
            ->assertForbidden();
    }

    public function test_event_yang_ditutup_tidak_bisa_diikuti(): void
    {
        [, $event] = $this->buatEventDenganStatus('ditutup');

        $this->actingAs(User::factory()->pengunjung()->create())
            ->postJson(route('api.v1.pengunjung.events.bergabung', $event->event_id))
            ->assertStatus(422);
    }
}
