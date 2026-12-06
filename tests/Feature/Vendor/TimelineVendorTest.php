<?php

namespace Tests\Feature\Vendor;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-11 / PBI-072: Vendor/UMKM melihat rundown dan jadwal kegiatan event yang diikutinya.
class TimelineVendorTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $akunEo = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Alun-alun, Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function vendorAnggota(string $status = KeanggotaanEvent::STATUS_DITERIMA): User
    {
        $vendor = User::factory()->vendor()->create();

        KeanggotaanEvent::create([
            'event_id' => $this->event->event_id,
            'akun_id' => $vendor->id,
            'status_keanggotaan' => $status,
        ]);

        return $vendor;
    }

    private function agenda(string $judul, int $hari, int $jam): Timeline
    {
        return Timeline::create([
            'event_id' => $this->event->event_id,
            'judul_aktivitas' => $judul,
            'waktu_mulai' => today()->addDays($hari)->setTime($jam, 0),
            'waktu_selesai' => today()->addDays($hari)->setTime($jam + 1, 30),
        ]);
    }

    public function test_vendor_melihat_rundown_dan_jadwal_event_yang_diikuti(): void
    {
        $vendor = $this->vendorAnggota();
        $this->agenda('Pembukaan', 2, 8);
        $this->agenda('Pentas utama', 3, 19);

        Tugas::create([
            'event_id' => $this->event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Tata suara dan panggung',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('mitra/timeline/Index')
                ->where('path', '/vendor/timeline')
                ->where('alamatEvent', '/vendor/events')
                ->where('event.id', $this->event->event_id)
                ->where('ringkasan.agenda', 2)
                ->where('ringkasan.tenggat', 1)
                ->where('jadwal.0.judul', 'Pembukaan')
                ->where('jadwal.0.mulai', today()->addDays(2)->format('Y-m-d').'T08:00')
                ->where('jadwal.0.selesai', today()->addDays(2)->format('Y-m-d').'T09:30')
                ->where('jadwal.1.judul', 'Pentas utama')
                ->where('jadwal.2.jenis', 'tenggat')
            );
    }

    public function test_perubahan_jadwal_yang_disimpan_eo_tampil_di_kalender_vendor(): void
    {
        $vendor = $this->vendorAnggota();
        $akunEo = $this->event->eo->akun;
        $agenda = $this->agenda('Pembukaan', 2, 8);

        $this->travel(5)->seconds();

        $this->actingAs($akunEo)
            ->putJson("/api/v1/eo/events/{$this->event->event_id}/rundown/{$agenda->timeline_id}", [
                'judul_aktivitas' => 'Pembukaan Resmi',
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertOk();

        $this->actingAs($vendor)
            ->get(route('vendor.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('jadwal.0.judul', 'Pembukaan Resmi')
                ->where('jadwal.0.mulai', today()->addDays(3)->format('Y-m-d').'T10:00')
                ->where('jadwal.0.diperbarui', now()->format('Y-m-d\TH:i'))
            );
    }

    public function test_vendor_yang_belum_diterima_tidak_melihat_jadwal(): void
    {
        $this->agenda('Pembukaan', 2, 8);

        foreach ([KeanggotaanEvent::STATUS_MENUNGGU, KeanggotaanEvent::STATUS_DITOLAK] as $status) {
            $vendor = $this->vendorAnggota($status);

            $this->actingAs($vendor)
                ->get(route('vendor.timeline.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('event', null)
                    ->has('jadwal', 0)
                );

            $this->actingAs($vendor)
                ->get(route('vendor.timeline.index', ['event' => $this->event->event_id]))
                ->assertNotFound();
        }
    }

    public function test_vendor_tidak_melihat_tenggat_tugas_vendor_lain(): void
    {
        $vendor = $this->vendorAnggota();
        $lain = $this->vendorAnggota();

        Tugas::create([
            'event_id' => $this->event->event_id,
            'penerima_akun_id' => $lain->id,
            'judul' => 'Tugas vendor lain',
            'tanggal_deadline' => today()->addDay()->setTime(9, 0),
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page->where('ringkasan.tenggat', 0));
    }

    public function test_hanya_vendor_yang_dapat_membuka_halaman(): void
    {
        $this->get('/vendor/timeline')->assertRedirect('/login');

        $this->actingAs(User::factory()->komunitas()->create())
            ->get('/vendor/timeline')
            ->assertForbidden();
    }

    public function test_menu_timeline_vendor_aktif(): void
    {
        $this->actingAs(User::factory()->vendor()->create())
            ->get(route('vendor.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Timeline & Kalender' && $item['href'] === '/vendor/timeline'))
            );
    }
}
