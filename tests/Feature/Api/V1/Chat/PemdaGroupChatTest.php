<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\Event;
use App\Models\PesanChat;
use App\Models\User;
use App\Services\RoleMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-052: Pemerintah Daerah memakai group chat event.
// Aturan akses mengikuti PBI-050: mitra boleh masuk tanpa pendaftaran event.
class PemdaGroupChatTest extends TestCase
{
    use ChatTestHelpers;
    use RefreshDatabase;

    public function test_pemda_membuka_halaman_group_chat(): void
    {
        $pemda = User::factory()->pemda()->create();

        $this->actingAs($pemda)
            ->get('/pemda/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Index')
                ->where('path', '/pemda/chat')
                ->where('awalan', 'pemda')
                ->where('bolehBuatRuang', false)
                ->has('events', 0)
                ->has('ruang', 0));
    }

    public function test_menu_group_chat_pemda_mengarah_ke_halaman_pemda(): void
    {
        $pemda = User::factory()->pemda()->create();

        $item = collect(app(RoleMenuService::class)->untuk($pemda)['items'])
            ->firstWhere('label', 'Group Chat');

        $this->assertNotNull($item);
        $this->assertSame('/pemda/chat', $item['href']);
    }

    public function test_pemda_melihat_ruang_dari_event_yang_bisa_dibaca(): void
    {
        [, , $event] = $this->buatEventChat();
        [, , $eventDraft] = $this->buatEventChat(Event::STATUS_DRAFT, 'Event Draft');
        $grup = $this->buatRuangEvent($event, 'Ruang Terbuka');
        $this->buatRuangEvent($eventDraft, 'Ruang Draft');

        $this->actingAs(User::factory()->pemda()->create())
            ->get('/pemda/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ruang', 1)
                ->where('ruang.0.nama', 'Ruang Terbuka')
                ->where('ruang.0.href', "/pemda/chat/{$grup->grup_chat_id}"));
    }

    public function test_pemda_dapat_membuka_ruang_event_tanpa_menjadi_peserta(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang koordinasi izin');

        $this->actingAs(User::factory()->pemda()->create())
            ->get("/pemda/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('awalan', 'pemda')
                ->where('bolehKirim', true)
                ->where('ruang.nama', 'Ruang koordinasi izin'));
    }

    public function test_pemda_dapat_mengirim_dan_membaca_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $pemda = User::factory()->pemda()->create();

        $this->actingAs($pemda)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Mohon unggah berkas izin keramaian.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Mohon unggah berkas izin keramaian.')
            ->assertJsonPath('data.pengirim.id', $pemda->id);

        $this->assertDatabaseHas('pesan_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $pemda->id,
            'isi_pesan' => 'Mohon unggah berkas izin keramaian.',
        ]);

        $this->actingAs($pemda)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isi_pesan', 'Mohon unggah berkas izin keramaian.')
            ->assertJsonPath('data.0.pengirim.name', $pemda->name);
    }

    public function test_pemda_tidak_dapat_membuat_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();

        $this->actingAs(User::factory()->pemda()->create())
            ->post('/eo/chat', [
                'event_id' => $event->event_id,
                'nama_grup' => 'Ruang dari pemda',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_pemda_tidak_dapat_menghapus_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);

        $this->actingAs(User::factory()->pemda()->create())
            ->delete("/eo/chat/{$grup->grup_chat_id}")
            ->assertForbidden();

        $this->assertDatabaseHas('grup_chat', ['grup_chat_id' => $grup->grup_chat_id]);
    }

    public function test_pemda_pada_event_ditutup_hanya_bisa_membaca(): void
    {
        [, , $event] = $this->buatEventChat(Event::STATUS_DITUTUP);
        $grup = $this->buatRuangEvent($event);
        $pemda = User::factory()->pemda()->create();

        $this->actingAs($pemda)
            ->get("/pemda/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bolehKirim', false));

        $this->actingAs($pemda)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($pemda)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan setelah event ditutup.',
            ])
            ->assertForbidden();

        $this->assertSame(0, PesanChat::query()->count());
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/pemda/chat')->assertRedirect('/login');
    }
}
