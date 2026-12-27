<?php

namespace Tests\Feature\Dashboard;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-12 / PBI-075: ringkasan kelengkapan persiapan EO mencerminkan data
// event, dokumen, dan tugas yang tersimpan.
class Pbi075DashboardEoTest extends TestCase
{
    use RefreshDatabase;

    private function buatEoDanEvent(): array
    {
        $user = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => 'EO Uji Dokumen',
            'status_verifikasi' => 'disetujui',
        ]);

        $event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Event Uji Dokumen',
            'lokasi' => 'Banyumas',
            'tanggal_mulai' => today()->addDays(5),
            'tanggal_selesai' => today()->addDays(6),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        return [$user, $event];
    }

    public function test_kelengkapan_persiapan_menampilkan_dokumen_yang_tersimpan(): void
    {
        [$user, $event] = $this->buatEoDanEvent();

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/Dashboard')
                ->where('ringkasan.kebutuhanTotal', 7)
                ->where('kebutuhan.6.judul', 'Dokumen dan layout')
                ->where('kebutuhan.6.keterangan', 'Belum ada dokumen')
                ->where('kebutuhan.6.status', 'belum_ada')
                ->where('kebutuhan.6.siap', false)
                ->where('ringkasan.kebutuhanSiap', 0));

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $user->id,
            'nama_dokumen' => 'Denah Venue.pdf',
            'jenis' => DokumenEvent::JENIS_LAYOUT,
            'lokasi_file' => 'dokumen-event/denah-venue.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($user)->get(route('eo.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kebutuhan.6.keterangan', '1 dokumen tersimpan')
                ->where('kebutuhan.6.status', 'tersedia')
                ->where('kebutuhan.6.siap', true)
                ->where('ringkasan.kebutuhanSiap', 1)
                ->where('ringkasan.persiapanPersen', 14));
    }
}
