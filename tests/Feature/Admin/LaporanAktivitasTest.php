<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Eo;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-13 / PBI-080: halaman tinjauan laporan aktivitas keseluruhan untuk
// Pengelola Platform (Admin).
class LaporanAktivitasTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        $user = User::factory()->admin()->create();
        Admin::create(['akun_id' => $user->id]);

        return $user;
    }

    private function buatEoEvent(): array
    {
        $userEo = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $userEo->id,
            'nama_eo_organisasi' => 'EO Banyumas',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->subDays(10),
            'tanggal_selesai' => today()->subDays(5),
            'lokasi' => 'Purwokerto',
            'status_event' => Event::STATUS_DITUTUP,
            'tanggal_ditutup' => now(),
        ]);

        return [$userEo, $eo, $event];
    }

    public function test_admin_dapat_membuka_halaman_laporan_aktivitas(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, $eo, $event] = $this->buatEoEvent();

        LaporanEvaluasi::create([
            'event_id' => $event->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Festival berjalan lancar.',
            'evaluasi' => 'Target peserta terlampaui.',
            'tanggal_disimpan' => now(),
        ]);

        RiwayatAktivitas::create([
            'akun_id' => $eoUser->id,
            'event_id' => $event->event_id,
            'jenis_aktivitas' => 'membuat_event',
            'deskripsi' => 'Membuat event Festival Budaya Banyumas.',
            'waktu_aktivitas' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/laporan/Index')
                ->where('daftarJenis', fn ($jenis) => collect($jenis)->contains('membuat_event')
                    && collect($jenis)->contains('laporan_evaluasi'))
                ->where('daftarEvent', fn ($events) => collect($events)->contains(
                    fn ($e) => $e['event_id'] === $event->event_id
                ))
                ->where('totalAktivitasTercatat', 1));
    }

    public function test_menu_sidebar_admin_memuat_laporan_aktivitas_yang_aktif(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)->contains(
                    fn ($item) => $item['label'] === 'Laporan Aktivitas'
                        && $item['href'] === '/admin/laporan'
                )));
    }

    public function test_selain_admin_tidak_dapat_membuka_halaman(): void
    {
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
                ->get(route('admin.laporan.index'))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.laporan.index'))
            ->assertRedirect(route('login'));
    }
}
