<?php

namespace Tests\Feature\Dashboard;

use App\Models\Eo;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// F-12 / PBI-076: Dashboard Pengelola Platform menampilkan ringkasan dan
// status event, serta hanya dapat diakses oleh Pengelola Platform.
class Pbi076DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(string $status, int $mulai, int $selesai): Event
    {
        $eoUser = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $eoUser->id,
            'nama_eo_organisasi' => 'EO Uji Monitoring',
            'status_verifikasi' => 'disetujui',
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Event Monitoring '.uniqid(),
            'lokasi' => 'Purwokerto',
            'tanggal_mulai' => today()->addDays($mulai),
            'tanggal_selesai' => today()->addDays($selesai),
            'status_event' => $status,
        ]);
    }

    /** @return array<string, array{string}> */
    public static function peranNonAdmin(): array
    {
        return [
            'eo' => ['eo'],
            'vendor' => ['vendor'],
            'pemda' => ['pemda'],
            'komunitas' => ['komunitas'],
            'akademisi' => ['akademisi'],
            'media' => ['media'],
            'pengunjung' => ['pengunjung'],
        ];
    }

    public function test_admin_melihat_ringkasan_dan_status_event(): void
    {
        $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN, -1, 2); // berjalan
        $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN, 5, 6);  // akan berlangsung
        $this->buatEvent(Event::STATUS_MENUNGGU_VERIFIKASI, 7, 8);
        $this->buatEvent(Event::STATUS_DITUTUP, -10, -9);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('ringkasan.eventBerjalan', 1)
                ->where('ringkasan.eventTerpublikasi', 1)
                ->where('ringkasan.eventAktif', 2)
                ->has('statusEvent', 4)
                ->where('statusEvent.0.kunci', 'berjalan')
                ->where('statusEvent.0.jumlah', 1)
                ->where('statusEvent.1.kunci', 'dipublikasikan')
                ->where('statusEvent.1.jumlah', 1)
                ->where('statusEvent.2.kunci', 'menunggu')
                ->where('statusEvent.2.jumlah', 1)
                ->where('statusEvent.3.kunci', 'selesai')
                ->where('statusEvent.3.jumlah', 1));
    }

    #[DataProvider('peranNonAdmin')]
    public function test_peran_selain_pengelola_tidak_dapat_mengakses_dashboard_admin(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }
}
