<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\Event;
use App\Models\PesanChat;
use App\Models\User;
use App\Services\RoleMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-055: Media berkomunikasi lewat group chat event.
// Aturan akses mengikuti PBI-050: mitra boleh masuk tanpa pendaftaran event.
class MediaGroupChatTest extends TestCase
{
    use ChatTestHelpers;
    use RefreshDatabase;

    public function test_media_membuka_halaman_group_chat(): void
    {
        $media = User::factory()->media()->create();

        $this->actingAs($media)
            ->get('/media/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Index')
                ->where('path', '/media/chat')
                ->where('awalan', 'media')
                ->where('bolehBuatRuang', false)
                ->has('events', 0)
                ->has('ruang', 0));
    }

    public function test_menu_group_chat_media_mengarah_ke_halaman_media(): void
    {
        $media = User::factory()->media()->create();

        $item = collect(app(RoleMenuService::class)->untuk($media)['items'])
            ->firstWhere('label', 'Group Chat');

        $this->assertNotNull($item);
        $this->assertSame('/media/chat', $item['href']);
    }

    public function test_media_melihat_ruang_dari_event_yang_bisa_dibaca(): void
    {
        [, , $event] = $this->buatEventChat();
        [, , $eventDraft] = $this->buatEventChat(Event::STATUS_DRAFT, 'Event Draft');
        $grup = $this->buatRuangEvent($event, 'Ruang Terbuka');
        $this->buatRuangEvent($eventDraft, 'Ruang Draft');

        $this->actingAs(User::factory()->media()->create())
            ->get('/media/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ruang', 1)
                ->where('ruang.0.nama', 'Ruang Terbuka')
                ->where('ruang.0.href', "/media/chat/{$grup->grup_chat_id}"));
    }

    public function test_media_dapat_membuka_ruang_event_tanpa_menjadi_peserta(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang liputan media');

        $this->actingAs(User::factory()->media()->create())
            ->get("/media/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('awalan', 'media')
                ->where('bolehKirim', true)
                ->where('ruang.nama', 'Ruang liputan media'));
    }

    public function test_media_dapat_mengirim_dan_membaca_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $media = User::factory()->media()->create();

        $this->actingAs($media)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Kami akan meliput acara pukul sembilan.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Kami akan meliput acara pukul sembilan.')
            ->assertJsonPath('data.pengirim.id', $media->id);

        $this->assertDatabaseHas('pesan_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $media->id,
            'isi_pesan' => 'Kami akan meliput acara pukul sembilan.',
        ]);

        $this->actingAs($media)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isi_pesan', 'Kami akan meliput acara pukul sembilan.')
            ->assertJsonPath('data.0.pengirim.name', $media->name);
    }

    public function test_pesan_media_tampil_di_halaman_ruang_event(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang komunikasi event');
        $media = User::factory()->media()->create();

        $this->actingAs($media)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan media untuk EO.',
            ])
            ->assertCreated();

        $this->actingAs($media)
            ->get("/media/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.nama', 'Ruang komunikasi event')
                ->has('pesan', 1)
                ->where('pesan.0.isi_pesan', 'Pesan media untuk EO.'));
    }

    public function test_media_tidak_dapat_membuat_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();

        $this->actingAs(User::factory()->media()->create())
            ->post('/eo/chat', [
                'event_id' => $event->event_id,
                'nama_grup' => 'Ruang dari media',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_media_tidak_dapat_menghapus_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);

        $this->actingAs(User::factory()->media()->create())
            ->delete("/eo/chat/{$grup->grup_chat_id}")
            ->assertForbidden();

        $this->assertDatabaseHas('grup_chat', ['grup_chat_id' => $grup->grup_chat_id]);
    }

    public function test_media_pada_event_ditutup_hanya_bisa_membaca(): void
    {
        [, , $event] = $this->buatEventChat(Event::STATUS_DITUTUP);
        $grup = $this->buatRuangEvent($event);
        $media = User::factory()->media()->create();

        $this->actingAs($media)
            ->get("/media/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bolehKirim', false));

        $this->actingAs($media)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($media)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan setelah event ditutup.',
            ])
            ->assertForbidden();

        $this->assertSame(0, PesanChat::query()->count());
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/media/chat')->assertRedirect('/login');
    }
}
