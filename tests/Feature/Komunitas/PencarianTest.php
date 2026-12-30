<?php

namespace Tests\Feature\Komunitas;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-15 / PBI-094: Komunitas Lokal mencari informasi event, jadwal, dan tugas.
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(
        string $nama,
        string $status = Event::STATUS_DIPUBLIKASIKAN
    ): Event {
        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Pengujian PBI-094',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(10),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-094.',
            'status_event' => $status,
        ]);
    }

    private function hubungkanKomunitas(
        User $komunitas,
        Event $event,
        string $status = KeanggotaanEvent::STATUS_DITERIMA
    ): void {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $komunitas->id,
            'status_keanggotaan' => $status,
            'tanggal_bergabung' => now(),
        ]);
    }

    public function test_komunitas_dapat_mencari_event_jadwal_dan_tugas_event_diikuti(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $event = $this->buatEvent('Festival Kuliner Banyumas');

        $this->hubungkanKomunitas($komunitas, $event);

        $jadwal = Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Lomba Kuliner Tradisional',
            'deskripsi' => 'Kompetisi masakan daerah.',
            'waktu_mulai' => today()->setTime(9, 0),
            'waktu_selesai' => today()->setTime(12, 0),
        ]);

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Persiapan Stand Kuliner',
            'deskripsi' => 'Menyiapkan perlengkapan stand.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ]);

        $this->actingAs($komunitas)
            ->get(route('komunitas.pencarian.index', ['q' => 'Kuliner']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('komunitas/pencarian/Index')
                ->where('q', 'Kuliner')
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->where(
                    'hasil.events.0.href',
                    "/komunitas/events/{$event->event_id}"
                )
                ->has('hasil.jadwal', 1)
                ->where('hasil.jadwal.0.id', $jadwal->timeline_id)
                ->where('hasil.jadwal.0.judul', 'Lomba Kuliner Tradisional')
                ->has('hasil.tugas', 1)
                ->where('hasil.tugas.0.id', $tugas->tugas_id)
                ->where('hasil.tugas.0.judul', 'Persiapan Stand Kuliner')
                ->where('hasil.tugas.0.event', 'Festival Kuliner Banyumas'));
    }

    public function test_pencarian_komunitas_hanya_menampilkan_event_yang_diikuti(): void
    {
        $komunitas = User::factory()->komunitas()->create();

        $eventDiikuti = $this->buatEvent('Festival Banyumas');
        $eventLain = $this->buatEvent('Festival Purwokerto');
        $eventMenunggu = $this->buatEvent('Festival Menunggu');

        $this->hubungkanKomunitas($komunitas, $eventDiikuti);
        $this->hubungkanKomunitas(
            $komunitas,
            $eventMenunggu,
            KeanggotaanEvent::STATUS_MENUNGGU
        );

        Timeline::create([
            'event_id' => $eventDiikuti->event_id,
            'judul_aktivitas' => 'Pembukaan Festival Banyumas',
            'waktu_mulai' => today()->setTime(9, 0),
            'waktu_selesai' => today()->setTime(10, 0),
        ]);

        Timeline::create([
            'event_id' => $eventLain->event_id,
            'judul_aktivitas' => 'Pembukaan Festival Purwokerto',
            'waktu_mulai' => today()->setTime(9, 0),
            'waktu_selesai' => today()->setTime(10, 0),
        ]);

        Timeline::create([
            'event_id' => $eventMenunggu->event_id,
            'judul_aktivitas' => 'Pembukaan Festival Menunggu',
            'waktu_mulai' => today()->setTime(9, 0),
            'waktu_selesai' => today()->setTime(10, 0),
        ]);

        Tugas::create([
            'event_id' => $eventDiikuti->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Tugas Festival Banyumas',
            'deskripsi' => 'Tugas event yang diikuti.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        Tugas::create([
            'event_id' => $eventLain->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Tugas Festival Purwokerto',
            'deskripsi' => 'Tugas event yang tidak diikuti.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $this->actingAs($komunitas)
            ->get(route('komunitas.pencarian.index', ['q' => 'Festival']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $eventDiikuti->event_id)
                ->has('hasil.jadwal', 1)
                ->where('hasil.jadwal.0.event', 'Festival Banyumas')
                ->has('hasil.tugas', 1)
                ->where('hasil.tugas.0.event', 'Festival Banyumas'));
    }

    public function test_komunitas_tidak_melihat_tugas_milik_pengguna_lain(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $komunitasLain = User::factory()->komunitas()->create();
        $event = $this->buatEvent('Festival Budaya Banyumas');

        $this->hubungkanKomunitas($komunitas, $event);

        Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $komunitas->id,
            'judul' => 'Tugas Komunitas Utama',
            'deskripsi' => 'Tugas milik komunitas yang sedang masuk.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ]);

        Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $komunitasLain->id,
            'judul' => 'Tugas Komunitas Lain',
            'deskripsi' => 'Tugas milik komunitas lain.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ]);

        $this->actingAs($komunitas)
            ->get(route('komunitas.pencarian.index', ['q' => 'Tugas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.tugas', 1)
                ->where('hasil.tugas.0.judul', 'Tugas Komunitas Utama'));
    }

    public function test_pencarian_komunitas_tanpa_kata_kunci_dan_tanpa_hasil_kosong(): void
    {
        $komunitas = User::factory()->komunitas()->create();

        $this->actingAs($komunitas)
            ->get(route('komunitas.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', '')
                ->has('hasil.events', 0)
                ->has('hasil.jadwal', 0)
                ->has('hasil.tugas', 0));

        $this->actingAs($komunitas)
            ->get(route('komunitas.pencarian.index', ['q' => 'KataTidakDitemukan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', 'KataTidakDitemukan')
                ->has('hasil.events', 0)
                ->has('hasil.jadwal', 0)
                ->has('hasil.tugas', 0));
    }

    public function test_hanya_komunitas_yang_dapat_membuka_halaman_pencarian(): void
    {
        $this->get(route('komunitas.pencarian.index'))
            ->assertRedirect('/login');

        foreach ([
            User::factory()->admin()->create(),
            User::factory()->eo()->create(),
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->media()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('komunitas.pencarian.index'))
                ->assertForbidden();
        }
    }

    public function test_menu_pencarian_komunitas_aktif(): void
    {
        $this->actingAs(User::factory()->komunitas()->create())
            ->get(route('komunitas.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Pencarian'
                        && $item['href'] === '/komunitas/pencarian')));
    }
}
