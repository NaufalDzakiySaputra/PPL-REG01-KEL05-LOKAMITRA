<?php

namespace Tests\Feature\Eo;

use App\Models\User;
use App\Models\VendorUmkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StakeholderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_eo_dapat_mencari_stakeholder_berdasarkan_nama_usaha(): void
    {
        $vendor = User::factory()->vendor()->create([
            'name' => 'Akun Vendor Contoh',
        ]);

        VendorUmkm::create([
            'akun_id' => $vendor->id,
            'nama_usaha' => 'Kopi Nusantara',
            'nama_pemilik' => 'Budi',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        $lainnya = User::factory()->vendor()->create();

        VendorUmkm::create([
            'akun_id' => $lainnya->id,
            'nama_usaha' => 'Toko Sejahtera',
            'nama_pemilik' => 'Andi',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        $this->actingAs(User::factory()->eo()->create())
            ->get(route('eo.stakeholders.index', ['q' => 'Nusantara']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/stakeholders/Index')
                ->where('filter.q', 'Nusantara')
                ->has('stakeholders.data', 1)
                ->where('stakeholders.data.0.nama', 'Kopi Nusantara'));
    }

    public function test_eo_dapat_mencari_stakeholder_berdasarkan_nama_akun(): void
    {
        $vendor = User::factory()->vendor()->create([
            'name' => 'Vendor Bintang Timur',
        ]);

        VendorUmkm::create([
            'akun_id' => $vendor->id,
            'nama_usaha' => 'Usaha Kuliner',
            'nama_pemilik' => 'Budi',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        $this->actingAs(User::factory()->eo()->create())
            ->get(route('eo.stakeholders.index', ['q' => 'Bintang Timur']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/stakeholders/Index')
                ->where('filter.q', 'Bintang Timur')
                ->has('stakeholders.data', 1)
                ->where('stakeholders.data.0.nama', 'Usaha Kuliner'));
    }

    public function test_pencarian_stakeholder_tanpa_hasil_menampilkan_daftar_kosong(): void
    {
        $this->actingAs(User::factory()->eo()->create())
            ->get(route('eo.stakeholders.index', ['q' => 'TidakAdaStakeholder']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/stakeholders/Index')
                ->where('filter.q', 'TidakAdaStakeholder')
                ->has('stakeholders.data', 0)
                ->where('stakeholders.total', 0));
    }
}
