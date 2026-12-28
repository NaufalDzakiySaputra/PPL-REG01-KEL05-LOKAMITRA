<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\Event;
use App\Models\PesanChat;
use App\Models\User;
use App\Services\RoleMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-054: Akademisi berkomunikasi lewat group chat event.
// Aturan akses mengikuti PBI-050: mitra boleh masuk tanpa pendaftaran event.
class AkademisiGroupChatTest extends TestCase
{
    use ChatTestHelpers;
    use RefreshDatabase;

    public function test_akademisi_membuka_halaman_group_chat(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $this->actingAs($akademisi)
            ->get('/akademisi/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Index')
                ->where('path', '/akademisi/chat')
                ->where('awalan', 'akademisi')
                ->where('bolehBuatRuang', false)
                ->has('events', 0)
                ->has('ruang', 0));
    }

    public function test_menu_group_chat_akademisi_mengarah_ke_halaman_akademisi(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $item = collect(app(RoleMenuService::class)->untuk($akademisi)['items'])
            ->firstWhere('label', 'Group Chat');

        $this->assertNotNull($item);
        $this->assertSame('/akademisi/chat', $item['href']);
    }

    public function test_akademisi_melihat_ruang_dari_event_yang_bisa_dibaca(): void
    {
        [, , $event] = $this->buatEventChat();
        [, , $eventDraft] = $this->buatEventChat(Event::STATUS_DRAFT, 'Event Draft');
        $grup = $this->buatRuangEvent($event, 'Ruang Terbuka');
        $this->buatRuangEvent($eventDraft, 'Ruang Draft');

        $this->actingAs(User::factory()->akademisi()->create())
            ->get('/akademisi/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ruang', 1)
                ->where('ruang.0.nama', 'Ruang Terbuka')
                ->where('ruang.0.href', "/akademisi/chat/{$grup->grup_chat_id}"));
    }

    public function test_akademisi_dapat_membuka_ruang_event_tanpa_menjadi_peserta(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang kajian akademisi');

        $this->actingAs(User::factory()->akademisi()->create())
            ->get("/akademisi/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('awalan', 'akademisi')
                ->where('bolehKirim', true)
                ->where('ruang.nama', 'Ruang kajian akademisi'));
    }

    public function test_akademisi_dapat_mengirim_dan_membaca_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $akademisi = User::factory()->akademisi()->create();

        $this->actingAs($akademisi)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Kami siap melakukan kajian dampak event.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Kami siap melakukan kajian dampak event.')
            ->assertJsonPath('data.pengirim.id', $akademisi->id);

        $this->assertDatabaseHas('pesan_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $akademisi->id,
            'isi_pesan' => 'Kami siap melakukan kajian dampak event.',
        ]);

        $this->actingAs($akademisi)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isi_pesan', 'Kami siap melakukan kajian dampak event.')
            ->assertJsonPath('data.0.pengirim.name', $akademisi->name);
    }

    public function test_pesan_akademisi_tampil_di_halaman_ruang_event(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event, 'Ruang komunikasi event');
        $akademisi = User::factory()->akademisi()->create();

        $this->actingAs($akademisi)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan akademisi untuk EO.',
            ])
            ->assertCreated();

        $this->actingAs($akademisi)
            ->get("/akademisi/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.nama', 'Ruang komunikasi event')
                ->has('pesan', 1)
                ->where('pesan.0.isi_pesan', 'Pesan akademisi untuk EO.'));
    }

    public function test_akademisi_tidak_dapat_membuat_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();

        $this->actingAs(User::factory()->akademisi()->create())
            ->post('/eo/chat', [
                'event_id' => $event->event_id,
                'nama_grup' => 'Ruang dari akademisi',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_akademisi_tidak_dapat_menghapus_ruang_chat(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);

        $this->actingAs(User::factory()->akademisi()->create())
            ->delete("/eo/chat/{$grup->grup_chat_id}")
            ->assertForbidden();

        $this->assertDatabaseHas('grup_chat', ['grup_chat_id' => $grup->grup_chat_id]);
    }

    public function test_akademisi_pada_event_ditutup_hanya_bisa_membaca(): void
    {
        [, , $event] = $this->buatEventChat(Event::STATUS_DITUTUP);
        $grup = $this->buatRuangEvent($event);
        $akademisi = User::factory()->akademisi()->create();

        $this->actingAs($akademisi)
            ->get("/akademisi/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bolehKirim', false));

        $this->actingAs($akademisi)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($akademisi)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan setelah event ditutup.',
            ])
            ->assertForbidden();

        $this->assertSame(0, PesanChat::query()->count());
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/akademisi/chat')->assertRedirect('/login');
    }
}
