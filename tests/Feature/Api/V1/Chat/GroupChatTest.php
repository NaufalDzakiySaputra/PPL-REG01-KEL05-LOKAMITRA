<?php

namespace Tests\Feature\Api\V1\Chat;

use App\Models\DivisiEvent;
use App\Models\Event;
use App\Models\GrupChat;
use App\Models\User;
use App\Services\RoleMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-049: group chat event dan divisi untuk EO serta lima peran mitra.
class GroupChatTest extends TestCase
{
    use ChatTestHelpers;
    use RefreshDatabase;

    public function test_eo_dapat_membuat_ruang_seluruh_event(): void
    {
        [$eo, , $event] = $this->buatEventChat();

        $respons = $this->actingAs($eo)->post('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Koordinasi umum',
            'lingkup' => 'event',
        ]);

        $grup = GrupChat::query()->firstOrFail();

        $respons->assertRedirect(route('eo.chat.show', $grup->grup_chat_id));

        $this->assertDatabaseHas('grup_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'event_id' => $event->event_id,
            'divisi_event_id' => null,
            'nama_grup' => 'Koordinasi umum',
        ]);
    }

    public function test_eo_dapat_membuat_ruang_seluruh_event_dengan_anggota_kosong(): void
    {
        // Regresi: frontend selalu mengirim anggota: [], jadi validasi min:1 tidak
        // boleh gagal untuk lingkup event.
        [$eo, , $event] = $this->buatEventChat();

        $respons = $this->actingAs($eo)->post('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang seluruh event dari frontend',
            'lingkup' => 'event',
            'anggota' => [],
        ]);

        $respons->assertRedirect();

        $this->assertDatabaseHas('grup_chat', [
            'nama_grup' => 'Ruang seluruh event dari frontend',
            'event_id' => $event->event_id,
            'divisi_event_id' => null,
        ]);
    }

    public function test_eo_dapat_membuat_ruang_divisi_beserta_anggotanya(): void
    {
        [$eo, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $komunitas = User::factory()->komunitas()->create();
        $this->jadikanPeserta($vendor, $event);
        $this->jadikanPeserta($komunitas, $event);

        $respons = $this->actingAs($eo)->post('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang konsumsi',
            'lingkup' => 'divisi',
            'nama_divisi' => 'Konsumsi',
            'anggota' => [$vendor->id, $komunitas->id],
        ]);

        $grup = GrupChat::query()->firstOrFail();
        $divisi = DivisiEvent::query()->firstOrFail();

        $respons->assertRedirect(route('eo.chat.show', $grup->grup_chat_id));

        $this->assertSame('Konsumsi', $divisi->nama_divisi);
        $this->assertSame($event->event_id, $divisi->event_id);
        $this->assertSame($divisi->divisi_event_id, $grup->divisi_event_id);
        $this->assertDatabaseHas('anggota_divisi', [
            'divisi_event_id' => $divisi->divisi_event_id,
            'akun_id' => $vendor->id,
        ]);
        $this->assertDatabaseHas('anggota_divisi', [
            'divisi_event_id' => $divisi->divisi_event_id,
            'akun_id' => $komunitas->id,
        ]);
    }

    public function test_nama_divisi_yang_sudah_ada_dipakai_ulang(): void
    {
        [$eo, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $komunitas = User::factory()->komunitas()->create();
        $this->jadikanPeserta($vendor, $event);
        $this->jadikanPeserta($komunitas, $event);

        $divisi = DivisiEvent::create([
            'event_id' => $event->event_id,
            'nama_divisi' => 'Publikasi',
        ]);
        $divisi->anggota()->sync([$vendor->id]);

        $this->actingAs($eo)->post('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang publikasi lanjutan',
            'lingkup' => 'divisi',
            'nama_divisi' => 'Publikasi',
            'anggota' => [$komunitas->id],
        ])->assertRedirect();

        $this->assertSame(1, DivisiEvent::query()->count());
        $this->assertSame(2, $divisi->anggota()->count());
        $this->assertDatabaseHas('anggota_divisi', [
            'divisi_event_id' => $divisi->divisi_event_id,
            'akun_id' => $vendor->id,
        ]);
        $this->assertDatabaseHas('anggota_divisi', [
            'divisi_event_id' => $divisi->divisi_event_id,
            'akun_id' => $komunitas->id,
        ]);
    }

    public function test_ruang_divisi_wajib_memilih_anggota(): void
    {
        [$eo, , $event] = $this->buatEventChat();

        $this->actingAs($eo)->postJson('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang tanpa anggota',
            'lingkup' => 'divisi',
            'nama_divisi' => 'Konsumsi',
        ])->assertUnprocessable()->assertJsonValidationErrors('anggota');

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_nama_ruang_wajib_diisi(): void
    {
        [$eo, , $event] = $this->buatEventChat();

        $this->actingAs($eo)->postJson('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => '',
            'lingkup' => 'event',
        ])->assertUnprocessable()->assertJsonValidationErrors('nama_grup');
    }

    public function test_anggota_divisi_harus_peserta_event_yang_diterima(): void
    {
        [$eo, , $event] = $this->buatEventChat();
        $pendaftar = User::factory()->vendor()->create();
        $this->jadikanPeserta($pendaftar, $event, 'menunggu');

        $this->actingAs($eo)->postJson('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang anggota tidak sah',
            'lingkup' => 'divisi',
            'nama_divisi' => 'Konsumsi',
            'anggota' => [$pendaftar->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('anggota');

        $this->assertDatabaseCount('divisi_event', 0);
    }

    public function test_eo_lain_tidak_dapat_membuat_ruang_pada_event_orang_lain(): void
    {
        [, , $event] = $this->buatEventChat();
        $eoLain = User::factory()->eo()->create();

        $this->actingAs($eoLain)->post('/eo/chat', [
            'event_id' => $event->event_id,
            'nama_grup' => 'Ruang EO lain',
            'lingkup' => 'event',
        ])->assertForbidden();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_non_eo_tidak_dapat_membuat_ruang(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->actingAs($vendor)
            ->post('/vendor/chat', ['nama_grup' => 'Ruang vendor'])
            ->assertMethodNotAllowed();

        $this->assertDatabaseCount('grup_chat', 0);
    }

    public function test_daftar_ruang_hanya_memuat_ruang_yang_boleh_diakses(): void
    {
        [$eo, , $event] = $this->buatEventChat();
        $vendorDivisi = User::factory()->vendor()->create();
        $vendorBiasa = User::factory()->vendor()->create();
        $vendorLuar = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendorDivisi, $event);
        $this->jadikanPeserta($vendorBiasa, $event);

        $this->buatRuangEvent($event, 'Ruang seluruh peserta');
        $this->buatRuangDivisi($event, 'Konsumsi', [$vendorDivisi], 'Ruang konsumsi');

        [, , $eventLain] = $this->buatEventChat('Event Chat Lain');
        $this->buatRuangEvent($eventLain, 'Ruang event lain');

        $this->actingAs($vendorDivisi)
            ->get('/vendor/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Index')
                ->where('awalan', 'vendor')
                ->where('bolehBuatRuang', false)
                ->has('ruang', 2)
                ->where(
                    'ruang',
                    fn ($ruang) => collect($ruang)
                        ->pluck('divisi')
                        ->filter()
                        ->values()
                        ->all() === ['Konsumsi'],
                ));

        $this->actingAs($vendorBiasa)
            ->get('/vendor/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('ruang', 1)
                ->where('ruang.0.nama', 'Ruang seluruh peserta'));

        $this->actingAs($vendorLuar)
            ->get('/vendor/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('ruang', 0));

        $this->actingAs($eo)
            ->get('/eo/chat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('bolehBuatRuang', true)
                ->has('ruang', 2)
                ->has('events', 1)
                ->where('events.0.id', $event->event_id));
    }

    public function test_anggota_divisi_dapat_membuka_ruang_divisi(): void
    {
        [$eo, , $event] = $this->buatEventChat();
        $anggotaDivisi = User::factory()->vendor()->create();
        $anggotaEvent = User::factory()->komunitas()->create();
        $this->jadikanPeserta($anggotaDivisi, $event);
        $this->jadikanPeserta($anggotaEvent, $event);

        [, $grup] = $this->buatRuangDivisi(
            $event,
            'Acara',
            [$anggotaDivisi],
            'Ruang divisi acara',
        );

        $this->actingAs($anggotaDivisi)
            ->get("/vendor/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.id', $grup->grup_chat_id)
                ->where('ruang.divisi', 'Acara')
                ->where('bolehKirim', true)
                ->has('ruang.anggota', 1)
                ->where('ruang.anggota.0.id', $anggotaDivisi->id));

        $this->actingAs($anggotaEvent)
            ->get("/komunitas/chat/{$grup->grup_chat_id}")
            ->assertNotFound();

        $this->actingAs($eo)
            ->get("/eo/chat/{$grup->grup_chat_id}")
            ->assertOk();
    }

    public function test_ruang_event_dapat_dibuka_semua_anggota_event(): void
    {
        [, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor, $event);
        $grup = $this->buatRuangEvent($event, 'Ruang seluruh peserta');

        $this->actingAs($vendor)
            ->get("/vendor/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.nama', 'Ruang seluruh peserta')
                ->where('ruang.divisi', null));
    }

    public function test_bukan_peserta_event_tidak_dapat_membuka_ruang(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $orangLuar = User::factory()->media()->create();

        $this->actingAs($orangLuar)
            ->get("/media/chat/{$grup->grup_chat_id}")
            ->assertNotFound();
    }

    public function test_peserta_dapat_mengirim_dan_membaca_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor, $event);
        $grup = $this->buatRuangEvent($event);

        $this->actingAs($vendor)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Siap, panggung selesai jam lima.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Siap, panggung selesai jam lima.')
            ->assertJsonPath('data.pengirim.id', $vendor->id);

        $this->assertDatabaseHas('pesan_chat', [
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $vendor->id,
            'isi_pesan' => 'Siap, panggung selesai jam lima.',
        ]);

        $this->actingAs($vendor)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isi_pesan', 'Siap, panggung selesai jam lima.')
            ->assertJsonPath('data.0.pengirim.name', $vendor->name);
    }

    public function test_pesan_kosong_ditolak(): void
    {
        [, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor, $event);
        $grup = $this->buatRuangEvent($event);

        $this->actingAs($vendor)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('isi_pesan');

        $this->assertDatabaseCount('pesan_chat', 0);
    }

    public function test_orang_luar_tidak_dapat_mengirim_pesan(): void
    {
        [, , $event] = $this->buatEventChat();
        $grup = $this->buatRuangEvent($event);
        $orangLuar = User::factory()->pemda()->create();

        $this->actingAs($orangLuar)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan dari luar ruang.',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('pesan_chat', 0);
    }

    public function test_event_ditutup_bisa_dibaca_tapi_tidak_bisa_dikirimi_pesan(): void
    {
        [$eo, , $event] = $this->buatEventChat(Event::STATUS_DITUTUP);
        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor, $event);
        $grup = $this->buatRuangEvent($event);

        $this->actingAs($vendor)
            ->get("/vendor/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('bolehKirim', false));

        $this->actingAs($vendor)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($vendor)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan setelah ditutup.',
            ])
            ->assertForbidden();

        $this->actingAs($eo)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan EO setelah ditutup.',
            ])
            ->assertForbidden();
    }

    public function test_event_diarsipkan_bisa_dibaca_tapi_tidak_bisa_dikirimi_pesan(): void
    {
        [, , $event] = $this->buatEventChat(Event::STATUS_DIARSIPKAN);
        $media = User::factory()->media()->create();
        $this->jadikanPeserta($media, $event);
        $grup = $this->buatRuangEvent($event);

        $this->actingAs($media)
            ->getJson("/api/v1/chat/{$grup->grup_chat_id}")
            ->assertOk();

        $this->actingAs($media)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan pada event arsip.',
            ])
            ->assertForbidden();
    }

    public function test_event_draft_tidak_bisa_dibuka(): void
    {
        [$eo, , $event] = $this->buatEventChat(Event::STATUS_DRAFT);
        $grup = $this->buatRuangEvent($event);

        $this->actingAs($eo)
            ->get("/eo/chat/{$grup->grup_chat_id}")
            ->assertNotFound();
    }

    public function test_halaman_show_menampilkan_pesan_dan_anggota_ruang(): void
    {
        [, , $event] = $this->buatEventChat();
        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor, $event);
        $grup = $this->buatRuangEvent($event, 'Ruang koordinasi');

        $this->actingAs($vendor)
            ->postJson("/api/v1/chat/{$grup->grup_chat_id}/pesan", [
                'isi_pesan' => 'Pesan pertama.',
            ])
            ->assertCreated();

        $this->actingAs($vendor)
            ->get("/vendor/chat/{$grup->grup_chat_id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chat/Show')
                ->where('ruang.nama', 'Ruang koordinasi')
                ->has('pesan', 1)
                ->where('pesan.0.isi_pesan', 'Pesan pertama.')
                ->has('ruang.anggota', 1)
                ->where('ruang.anggota.0.id', $vendor->id));
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/eo/chat')->assertRedirect('/login');
        $this->getJson('/api/v1/chat/1')->assertUnauthorized();
    }

    public function test_menu_group_chat_aktif_untuk_enam_peran(): void
    {
        $menu = app(RoleMenuService::class);

        foreach (['eo', 'vendor', 'pemda', 'komunitas', 'akademisi', 'media'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $item = collect($menu->untuk($user)['items'])
                ->firstWhere('label', 'Group Chat');

            $this->assertNotNull($item, "Menu Group Chat tidak ada untuk {$role}.");
            $this->assertNotNull($item['href'], "Menu Group Chat nonaktif untuk {$role}.");
        }
    }
}
