<?php

namespace Tests\Feature\Dashboard;

use App\Models\Eo;
use App\Models\Event;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-12 / PBI-077: progres pelaksanaan event pada dashboard EO berasal dari
// data tugas/status event dan tercermin setelah perubahan tersimpan.
class Pbi077ProgresEoTest extends TestCase
{
    use RefreshDatabase;

    private function buatEoDanEvent(): array
    {
        $user = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => 'EO Uji Progres',
            'status_verifikasi' => 'disetujui',
        ]);

        $event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Event Uji Progres',
            'lokasi' => 'Banyumas',
            'tanggal_mulai' => today()->addDays(5),
            'tanggal_selesai' => today()->addDays(6),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        return [$user, $event];
    }

    public function test_progres_tugas_pada_dashboard_berubah_setelah_status_tugas_diperbarui(): void
    {
        [$user, $event] = $this->buatEoDanEvent();
        $vendor = User::factory()->vendor()->create();

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Kesepakatan vendor konsumsi',
            'tanggal_deadline' => now()->addDays(2),
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ]);

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/Dashboard')
                ->where('ringkasan.tugasTotal', 1)
                ->where('ringkasan.tugasSelesai', 0)
                ->where('ringkasan.tugasBerjalan', 1)
                ->where('progresStakeholder.1.peran', 'Vendor/UMKM')
                ->where('progresStakeholder.1.selesai', 0)
                ->where('progresStakeholder.1.total', 1)
                ->where('progresStakeholder.1.persen', 0));

        $tugas->update(['status_tugas' => Tugas::STATUS_SELESAI]);

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ringkasan.tugasSelesai', 1)
                ->where('ringkasan.tugasBerjalan', 0)
                ->where('progresStakeholder.1.selesai', 1)
                ->where('progresStakeholder.1.total', 1)
                ->where('progresStakeholder.1.persen', 100));
    }

    public function test_status_event_pada_dashboard_mengikuti_perubahan_tersimpan(): void
    {
        [$user, $event] = $this->buatEoDanEvent();

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.status', Event::STATUS_DIPUBLIKASIKAN));

        $event->update(['status_event' => Event::STATUS_MENUNGGU_VERIFIKASI]);

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.status', Event::STATUS_MENUNGGU_VERIFIKASI));
    }
}
