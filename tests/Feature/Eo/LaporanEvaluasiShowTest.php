<?php

namespace Tests\Feature\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-13 / PBI-079: EO melihat laporan evaluasi event miliknya.
class LaporanEvaluasiShowTest extends TestCase
{
    use RefreshDatabase;

    private function eoAktif(string $nama = 'EO Banyumas'): array
    {
        $user = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => $nama,
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return [$user, $eo];
    }

    private function buatEvent(Eo $eo, string $status = Event::STATUS_DITUTUP, string $nama = 'Festival Budaya Banyumas'): Event
    {
        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->subDays(10),
            'tanggal_selesai' => today()->subDays(5),
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian PBI-079.',
            'status_event' => $status,
            'tanggal_ditutup' => $status === Event::STATUS_DITUTUP ? now() : null,
        ]);
    }

    private function buatLaporan(Event $event, array $ubah = []): LaporanEvaluasi
    {
        return LaporanEvaluasi::create(array_merge([
            'event_id' => $event->event_id,
            'eo_id' => $event->eo_id,
            'ringkasan' => 'Festival berjalan lancar dengan 2.000 pengunjung.',
            'evaluasi' => 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.',
            'kendala' => 'Cuaca hujan pada hari kedua.',
            'rekomendasi' => 'Siapkan tenda cadangan untuk tahun depan.',
            'tanggal_disimpan' => now(),
        ], $ubah));
    }

    public function test_eo_pemilik_melihat_laporan_evaluasi_yang_tersimpan(): void
    {
        [$user, $eo] = $this->eoAktif('EO Banyumas');
        $event = $this->buatEvent($eo);
        $laporan = $this->buatLaporan($event);

        $this->actingAs($user)
            ->get(route('eo.laporan.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/laporan/Show')
                ->where('event.id', $event->event_id)
                ->where('event.nama', 'Festival Budaya Banyumas')
                ->where('event.status', Event::STATUS_DITUTUP)
                ->where('eo.id', $eo->eo_id)
                ->where('eo.nama_organisasi', 'EO Banyumas')
                ->where('laporan.id', $laporan->laporan_evaluasi_id)
                ->where('laporan.event_id', $event->event_id)
                ->where('laporan.eo_id', $eo->eo_id)
                ->where('laporan.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.')
                ->where('laporan.evaluasi', 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.')
                ->where('laporan.kendala', 'Cuaca hujan pada hari kedua.')
                ->where('laporan.rekomendasi', 'Siapkan tenda cadangan untuk tahun depan.')
                ->whereNot('laporan.tanggal_disimpan', null));
    }

    public function test_eo_pemilik_melihat_pesan_belum_tersedia_jika_laporan_belum_ada(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->get(route('eo.laporan.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/laporan/Show')
                ->where('event.id', $event->event_id)
                ->where('laporan', null));
    }

    public function test_eo_lain_tidak_dapat_melihat_laporan_event_bukan_miliknya(): void
    {
        [, $eo] = $this->eoAktif();
        [$userLain] = $this->eoAktif('EO Lain');
        $event = $this->buatEvent($eo);
        $this->buatLaporan($event);

        $this->actingAs($userLain)
            ->get(route('eo.laporan.show', $event))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        [, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->get(route('eo.laporan.show', $event))
            ->assertRedirect(route('login'));

        $this->get(route('eo.laporan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_role_selain_eo_ditolak(): void
    {
        [, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        foreach ([
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->admin()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('eo.laporan.show', $event))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('eo.laporan.index'))
                ->assertForbidden();
        }
    }

    public function test_event_tidak_ada_menghasilkan_404(): void
    {
        [$user] = $this->eoAktif();

        $this->actingAs($user)
            ->get('/eo/laporan/999999')
            ->assertNotFound();
    }

    public function test_daftar_laporan_hanya_menampilkan_event_milik_eo_dan_menandai_laporan(): void
    {
        [$user, $eo] = $this->eoAktif();
        [, $eoLain] = $this->eoAktif('EO Lain');

        $ditutupTanpaLaporan = $this->buatEvent($eo, Event::STATUS_DITUTUP, 'Pasar Rakyat Lokal');
        $ditutupTanpaLaporan->update(['tanggal_ditutup' => now()->subDay()]);
        $ditutupDenganLaporan = $this->buatEvent($eo, Event::STATUS_DITUTUP, 'Festival Budaya');
        $this->buatLaporan($ditutupDenganLaporan);
        $this->buatEvent($eo, Event::STATUS_DIPUBLIKASIKAN, 'Event Masih Berjalan');
        $eventLain = $this->buatEvent($eoLain, Event::STATUS_DITUTUP, 'Event EO Lain');
        $this->buatLaporan($eventLain);

        $this->actingAs($user)
            ->get(route('eo.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/laporan/Index')
                ->has('events', 2)
                ->where('events.0.nama', 'Festival Budaya')
                ->where('events.0.punya_laporan', true)
                ->where('events.1.id', $ditutupTanpaLaporan->event_id)
                ->where('events.1.nama', 'Pasar Rakyat Lokal')
                ->where('events.1.punya_laporan', false));
    }

    public function test_halaman_detail_event_menampilkan_akses_ke_halaman_laporan(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);
        $this->buatLaporan($event);

        $this->actingAs($user)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->where('event.laporan_evaluasi.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.'));

        // Rute halaman laporan tersedia untuk tautan dari detail event.
        $this->assertSame(
            url('/eo/laporan/'.$event->event_id),
            route('eo.laporan.show', $event)
        );
    }

    public function test_menu_sidebar_laporan_eo_aktif(): void
    {
        [$user] = $this->eoAktif();

        $this->actingAs($user)
            ->get(route('eo.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)->contains(
                    fn ($item) => $item['label'] === 'Laporan'
                        && $item['href'] === '/eo/laporan'
                )));
    }

    public function test_api_pengambilan_laporan_menolak_eo_lain_dan_null_jika_belum_ada(): void
    {
        [$userPemilik, $eo] = $this->eoAktif();
        [$userLain] = $this->eoAktif('EO Lain');
        $event = $this->buatEvent($eo);

        $this->actingAs($userLain)
            ->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda bukan pemilik event ini.');

        $this->actingAs($userPemilik)
            ->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->buatLaporan($event);

        $this->actingAs($userPemilik)
            ->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertOk()
            ->assertJsonPath('data.event_id', $event->event_id)
            ->assertJsonPath('data.eo_id', $eo->eo_id)
            ->assertJsonPath('data.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.');
    }
}
