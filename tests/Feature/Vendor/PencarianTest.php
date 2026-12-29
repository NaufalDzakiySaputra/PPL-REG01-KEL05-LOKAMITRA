<?php

namespace Tests\Feature\Vendor;

use App\Models\Eo;
use App\Models\Event;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-15 / PBI-093: Vendor mencari event dan tugas.
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private Eo $eo;

    protected function setUp(): void
    {
        parent::setUp();

        $akunEo = User::factory()->eo()->create();

        $this->eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);
    }

    private function buatEvent(
        string $nama,
        string $status = Event::STATUS_DIPUBLIKASIKAN
    ): Event {
        return Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => $status,
        ]);
    }

    public function test_vendor_dapat_mencari_event_berdasarkan_kata_kunci(): void
    {
        $vendor = User::factory()->vendor()->create();

        $event = $this->buatEvent('Festival Kuliner Banyumas');
        $this->buatEvent('Pameran Teknologi');

        $this->actingAs($vendor)
            ->get(route('vendor.pencarian.index', ['q' => 'Kuliner']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vendor/pencarian/Index')
                ->where('q', 'Kuliner')
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->where('hasil.events.0.nama', 'Festival Kuliner Banyumas')
                ->has('hasil.tugas', 0)
            );
    }

    public function test_vendor_hanya_melihat_tugas_miliknya_sendiri(): void
    {
        $vendor = User::factory()->vendor()->create();
        $vendorLain = User::factory()->vendor()->create();

        $event = $this->buatEvent('Festival Kuliner');

        $tugasVendor = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Persiapan Booth Kuliner',
            'deskripsi' => 'Menyiapkan booth.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => 'berjalan',
        ]);

        Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendorLain->id,
            'judul' => 'Persiapan Booth Kuliner Vendor Lain',
            'deskripsi' => 'Tugas milik vendor lain.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.pencarian.index', ['q' => 'Booth Kuliner']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.tugas', 1)
                ->where('hasil.tugas.0.id', $tugasVendor->tugas_id)
                ->where('hasil.tugas.0.judul', 'Persiapan Booth Kuliner')
            );
    }

    public function test_vendor_tidak_melihat_tugas_dari_event_yang_tidak_dapat_diakses(): void
    {
        $vendor = User::factory()->vendor()->create();

        $event = $this->buatEvent(
            'Festival Kuliner Rahasia',
            Event::STATUS_DRAFT
        );

        Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Persiapan Event Rahasia',
            'deskripsi' => 'Tugas event yang belum dipublikasikan.',
            'tanggal_deadline' => today()->addDay()->setTime(12, 0),
            'status_tugas' => 'berjalan',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.pencarian.index', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 0)
                ->has('hasil.tugas', 0)
            );
    }

    public function test_hanya_vendor_yang_dapat_membuka_halaman_pencarian(): void
    {
        $this->get(route('vendor.pencarian.index'))
            ->assertRedirect('/login');

        $this->actingAs(User::factory()->komunitas()->create())
            ->get(route('vendor.pencarian.index'))
            ->assertForbidden();
    }

    public function test_menu_pencarian_vendor_aktif(): void
    {
        $this->actingAs(User::factory()->vendor()->create())
            ->get(route('vendor.pencarian.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Pencarian'
                        && $item['href'] === '/vendor/pencarian'))
            );
    }
}
