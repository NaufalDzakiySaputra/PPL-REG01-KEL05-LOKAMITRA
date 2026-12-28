<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\Event;
use App\Models\PesanChat;
use App\Models\User;
use App\Services\RoleMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-053: Komunitas Lokal memakai group chat event.
// Aturan akses mengikuti PBI-050: mitra boleh masuk tanpa pendaftaran event.
class KomunitasGroupChatTest extends TestCase
{
    use ChatTestHelpers;
    use RefreshDatabase;

    public function test_komunitas_membuka_halaman_group_chat(): void
    {
        $komunitas = User::factory()->komunitas()->create();

        $this->actingAs($komunitas)
            ->get('/komunitas/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Index')
                ->where('path', '/komunitas/chat')
                ->where('awalan', 'komunitas')
                ->where('bolehBuatRuang', false)
                ->has('events', 0)
                ->has('ruang', 0));
    }

    public function test_menu_group_chat_komunitas_mengarah_ke_halaman_komunitas(): void
    {
        $komunitas = User::factory()->komunitas()->create();

        $item = collect(app(RoleMenuService::class)->untuk($komunitas)['items'])
            ->firstWhere('label', 'Group Chat');

        $this->assertNotNull($item);
        $this->assertSame('/komunitas/chat', $item['href']);
    }

    public function test_komunitas_melihat_ruang_dari_event_yang_bisa_dibaca(): void
    {
        [, , $event] = $this->buatEventChat();
        [, , $eventDraft] = $this->buatEventChat(Event::STATUS_DRAFT, 'Event Draft');
        $grup = $this->buatRuangEvent($event, 'Ruang Terbuka');
        $this->buatRuangEvent($eventDraft, 'Ruang Draft');

        $this->actingAs(User::factory()->komunitas()->create())
            ->get('/komunitas/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ruang', 1)
                ->where('ruang.0.nama', 'Ruang Terbuka')
                ->where('ruang.0.href', "/komunitas/chat/{$grup->grup_chat_id}"));
    }

    public function test_komunitas_dapat_membuka_ruang_event_tanpa_menjadi_peserta(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang koordinasi komunitas');

        $this->actingAs(User::factory()->komunitas()->create())
            ->get("/komunitas/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('awalan', 'komunitas')
                ->where('bolehKirim', true)
                ->where('ruang.nama', 'Ruang koordinasi komunitas'));
    }

    public function test_komunitas_dapat_mengirim_dan_membaca_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $komunitas = User::factory()->komunitas()->create();

        $this->actingAs($komunitas)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Kami siap membantu pembukaan acara.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Kami siap membantu pembukaan acara.')
            ->assertJsonPath('data.pengirim.id', $komunitas->id);

        $this->assertDatabaseHas('pesan_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $komunitas->id,
            'isi_pesan' => 'Kami siap membantu pembukaan acara.',
        ]);

        $this->actingAs($komunitas)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isi_pesan', 'Kami siap membantu pembukaan acara.')
            ->assertJsonPath('data.0.pengirim.name', $komunitas->name);
    }

    public function test_pesan_komunitas_tampil_di_halaman_ruang_event(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang komunikasi event');
        $komunitas = User::factory()->komunitas()->create();

        $this->actingAs($komunitas)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan komunitas untuk EO.',
            ])
            ->assertCreated();

        $this->actingAs($komunitas)
            ->get("/komunitas/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.nama', 'Ruang komunikasi event')
                ->has('pesan', 1)
                ->where('pesan.0.isi_pesan', 'Pesan komunitas untuk EO.'));
    }

    public function test_komunitas_tidak_dapat_membuat_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();

        $this->actingAs(User::factory()->komunitas()->create())
            ->post('/eo/chat', [
                'event_id' => $event->event_id,
                'nama_grup' => 'Ruang dari komunitas',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_komunitas_tidak_dapat_menghapus_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);

        $this->actingAs(User::factory()->komunitas()->create())
            ->delete("/eo/chat/{$grup->grup_chat_id}")
            ->assertForbidden();

        $this->assertDatabaseHas('grup_chat', ['grup_chat_id' => $grup->grup_chat_id]);
    }

    public function test_komunitas_pada_event_ditutup_hanya_bisa_membaca(): void
    {
        [, , $event] = $this->buatEventChat(Event::STATUS_DITUTUP);
        $grup = $this->buatRuangEvent($event);
        $komunitas = User::factory()->komunitas()->create();

        $this->actingAs($komunitas)
            ->get("/komunitas/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bolehKirim', false));

        $this->actingAs($komunitas)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($komunitas)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan setelah event ditutup.',
            ])
            ->assertForbidden();

        $this->assertSame(0, PesanChat::query()->count());
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/komunitas/chat')->assertRedirect('/login');
    }
}
