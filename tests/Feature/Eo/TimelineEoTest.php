<?php

namespace Tests\Feature\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// PBI-068: EO menyusun rundown dan jadwal pada halaman Timeline & Kalender.
class TimelineEoTest extends TestCase
{
    use RefreshDatabase;

    private function eoAktif(): array
    {
        $user = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return [$user, $eo];
    }

    private function buatEvent(Eo $eo, array $override = []): Event
    {
        return Event::create(array_merge([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Alun-alun, Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ], $override));
    }

    private function alamatRundown(Event $event): string
    {
        return "/api/v1/eo/events/{$event->event_id}/rundown";
    }

    public function test_halaman_timeline_menampilkan_rundown_event_eo(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Penutupan',
            'waktu_mulai' => today()->addDays(4)->setTime(15, 0),
        ]);
        Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Pembukaan',
            'waktu_mulai' => today()->addDays(2)->setTime(8, 0),
            'waktu_selesai' => today()->addDays(2)->setTime(9, 30),
        ]);

        $this->actingAs($user)
            ->get(route('eo.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/timeline/Index')
                ->where('event.id', $event->event_id)
                ->where('event.dapat_diubah', true)
                ->has('events', 1)
                ->has('rundown', 2)
                ->where('rundown.0.judul', 'Pembukaan')
                ->where('rundown.0.mulai', today()->addDays(2)->format('Y-m-d').'T08:00')
                ->where('rundown.0.selesai', today()->addDays(2)->format('Y-m-d').'T09:30')
                ->where('rundown.1.judul', 'Penutupan')
                ->where('rundown.1.selesai', null)
            );
    }

    public function test_eo_dapat_memilih_event_lain_dan_hanya_miliknya(): void
    {
        [$user, $eo] = $this->eoAktif();
        [, $eoLain] = $this->eoAktif();
        $this->buatEvent($eo, ['nama_event' => 'Event Pertama']);
        $kedua = $this->buatEvent($eo, [
            'nama_event' => 'Event Kedua',
            'tanggal_mulai' => today()->addDays(20)->toDateString(),
            'tanggal_selesai' => today()->addDays(21)->toDateString(),
        ]);
        $milikLain = $this->buatEvent($eoLain, ['nama_event' => 'Milik EO Lain']);

        Timeline::create([
            'event_id' => $kedua->event_id,
            'judul_aktivitas' => 'Agenda Event Kedua',
            'waktu_mulai' => today()->addDays(20)->setTime(10, 0),
        ]);

        $this->actingAs($user)
            ->get(route('eo.timeline.index', ['event' => $kedua->event_id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.id', $kedua->event_id)
                ->has('events', 2)
                ->has('rundown', 1)
                ->where('rundown.0.judul', 'Agenda Event Kedua')
            );

        $this->actingAs($user)
            ->get(route('eo.timeline.index', ['event' => $milikLain->event_id]))
            ->assertNotFound();
    }

    public function test_eo_tanpa_event_melihat_keadaan_kosong(): void
    {
        [$user] = $this->eoAktif();

        $this->actingAs($user)
            ->get(route('eo.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event', null)
                ->has('events', 0)
                ->has('rundown', 0)
            );
    }

    public function test_event_ditutup_ditandai_tidak_dapat_diubah(): void
    {
        [$user, $eo] = $this->eoAktif();
        $this->buatEvent($eo, ['status_event' => Event::STATUS_DITUTUP]);

        $this->actingAs($user)
            ->get(route('eo.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page->where('event.dapat_diubah', false));
    }

    public function test_hanya_eo_yang_dapat_membuka_halaman_timeline(): void
    {
        $this->get('/eo/timeline')->assertRedirect('/login');

        $this->actingAs(User::factory()->vendor()->create())
            ->get('/eo/timeline')
            ->assertForbidden();
    }

    public function test_menu_timeline_eo_aktif(): void
    {
        [$user] = $this->eoAktif();

        $this->actingAs($user)
            ->get(route('eo.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Timeline & Kalender' && $item['href'] === '/eo/timeline'))
            );
    }

    public function test_rundown_valid_dalam_rentang_event_tersimpan_dan_tampil_di_timeline(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => 'Pembukaan',
                'deskripsi' => 'Sambutan panitia.',
                'waktu_mulai' => today()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertCreated();

        $this->assertDatabaseHas('timeline', [
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Pembukaan',
        ]);

        $this->actingAs($user)
            ->get(route('eo.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rundown', 1)
                ->where('rundown.0.judul', 'Pembukaan')
            );
    }

    public function test_rundown_di_hari_pertama_dan_terakhir_event_diterima(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => 'Mulai tengah malam',
                'waktu_mulai' => today()->addDays(2)->format('Y-m-d').'T00:00',
            ])
            ->assertCreated();

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => 'Akhir malam',
                'waktu_mulai' => today()->addDays(4)->format('Y-m-d').'T23:30',
                'waktu_selesai' => today()->addDays(4)->format('Y-m-d').'T23:59',
            ])
            ->assertCreated();
    }

    public function test_rundown_sebelum_event_dimulai_ditolak(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => 'Terlalu awal',
                'waktu_mulai' => today()->addDay()->setTime(23, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['waktu_mulai']);

        $this->assertDatabaseMissing('timeline', ['judul_aktivitas' => 'Terlalu awal']);
    }

    public function test_rundown_setelah_event_selesai_ditolak(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => 'Terlalu lambat',
                'waktu_mulai' => today()->addDays(4)->setTime(20, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(5)->setTime(1, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['waktu_selesai'])
            ->assertJsonMissingValidationErrors(['waktu_mulai']);
    }

    public function test_rundown_kosong_dan_waktu_selesai_sebelum_mulai_ditolak(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), [
                'judul_aktivitas' => '',
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul_aktivitas', 'waktu_selesai']);

        $this->actingAs($user)
            ->postJson($this->alamatRundown($event), ['judul_aktivitas' => 'Tanpa waktu'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['waktu_mulai']);
    }

    public function test_pembaruan_rundown_juga_dibatasi_rentang_event(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);
        $rundown = Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Pembukaan',
            'waktu_mulai' => today()->addDays(2)->setTime(8, 0),
        ]);

        $this->actingAs($user)
            ->putJson("{$this->alamatRundown($event)}/{$rundown->timeline_id}", [
                'judul_aktivitas' => 'Pembukaan',
                'waktu_mulai' => today()->addDays(30)->setTime(8, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['waktu_mulai']);
    }

    public function test_eo_lain_dan_event_ditutup_tidak_dapat_menyusun_rundown(): void
    {
        [$user, $eo] = $this->eoAktif();
        [$userLain] = $this->eoAktif();
        $event = $this->buatEvent($eo);
        $ditutup = $this->buatEvent($eo, ['status_event' => Event::STATUS_DITUTUP]);

        $isian = [
            'judul_aktivitas' => 'Rundown',
            'waktu_mulai' => today()->addDays(3)->setTime(8, 0)->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($userLain)
            ->postJson($this->alamatRundown($event), $isian)
            ->assertForbidden();

        $this->actingAs($user)
            ->postJson($this->alamatRundown($ditutup), $isian)
            ->assertForbidden();
    }
}
