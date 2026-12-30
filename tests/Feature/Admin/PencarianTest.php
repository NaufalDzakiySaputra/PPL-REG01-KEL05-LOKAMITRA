<?php

namespace Tests\Feature\Admin;

use App\Models\Eo;
use App\Models\Event;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-15 / PBI-091: Pengelola Platform mencari data event dan aktivitas.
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
            'nama_eo_organisasi' => 'EO Pengujian PBI-091',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(10),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-091.',
            'status_event' => $status,
        ]);
    }

    public function test_admin_dapat_mencari_event_berdasarkan_kata_kunci(): void
    {
        $admin = User::factory()->admin()->create();

        $event = $this->buatEvent('Festival Budaya Banyumas');
        $this->buatEvent('Pameran Teknologi');

        $this->actingAs($admin)
            ->get(route('admin.pencarian.index', ['q' => 'Budaya Banyumas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/pencarian/Index')
                ->where('q', 'Budaya Banyumas')
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->where('hasil.events.0.nama', 'Festival Budaya Banyumas')
                ->where('hasil.events.0.href', "/admin/events/{$event->event_id}")
                ->has('hasil.aktivitas', 0));
    }

    public function test_admin_dapat_mencari_aktivitas_berdasarkan_kata_kunci(): void
    {
        $admin = User::factory()->admin()->create();
        $pelaku = User::factory()->vendor()->create(['name' => 'Budi Santoso']);
        $event = $this->buatEvent('Festival Budaya Banyumas');

        RiwayatAktivitas::create([
            'akun_id' => $pelaku->id,
            'event_id' => $event->event_id,
            'jenis_aktivitas' => 'unggah_dokumen',
            'deskripsi' => 'Mengunggah dokumen izin festival.',
            'waktu_aktivitas' => now(),
        ]);

        RiwayatAktivitas::create([
            'akun_id' => $admin->id,
            'event_id' => $event->event_id,
            'jenis_aktivitas' => 'verifikasi_event',
            'deskripsi' => 'Memverifikasi event festival.',
            'waktu_aktivitas' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pencarian.index', ['q' => 'dokumen izin']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 0)
                ->has('hasil.aktivitas', 1)
                ->where('hasil.aktivitas.0.jenis', 'unggah_dokumen')
                ->where('hasil.aktivitas.0.pelaku', 'Budi Santoso')
                ->where('hasil.aktivitas.0.event', 'Festival Budaya Banyumas'));

        $this->actingAs($admin)
            ->get(route('admin.pencarian.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.aktivitas', 1)
                ->where('hasil.aktivitas.0.jenis', 'unggah_dokumen'));
    }

    public function test_pencarian_admin_tanpa_kata_kunci_dan_tanpa_hasil_kosong(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', '')
                ->has('hasil.events', 0)
                ->has('hasil.aktivitas', 0));

        $this->actingAs($admin)
            ->get(route('admin.pencarian.index', ['q' => 'KataTidakDitemukan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', 'KataTidakDitemukan')
                ->has('hasil.events', 0)
                ->has('hasil.aktivitas', 0));
    }

    public function test_hanya_admin_yang_dapat_membuka_halaman_pencarian(): void
    {
        $this->get(route('admin.pencarian.index'))
            ->assertRedirect('/login');

        foreach ([
            User::factory()->eo()->create(),
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->media()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('admin.pencarian.index'))
                ->assertForbidden();
        }
    }

    public function test_menu_pencarian_admin_aktif(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Pencarian'
                        && $item['href'] === '/admin/pencarian')));
    }
}
