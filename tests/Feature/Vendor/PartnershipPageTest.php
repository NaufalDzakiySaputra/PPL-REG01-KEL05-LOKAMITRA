<?php

namespace Tests\Feature\Vendor;

use App\Models\User;
use App\Models\VendorUmkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-051: halaman kerja sama vendor.
class PartnershipPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_membuka_halaman_kerja_sama(): void
    {
        $vendor = User::factory()->vendor()->create();

        VendorUmkm::create([
            'akun_id' => $vendor->id,
            'nama_usaha' => 'Katering Bu Sari',
            'nama_pemilik' => 'Sari',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.kerja-sama.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vendor/kerja-sama/Index')
                ->where('menu.items.2.label', 'Kerja Sama')
                ->where('menu.items.2.href', '/vendor/kerja-sama'));
    }

    public function test_peran_selain_vendor_tidak_boleh_membuka_halaman(): void
    {
        foreach ([
            User::factory()->eo()->create(),
            User::factory()->pemda()->create(),
            User::factory()->admin()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('vendor.kerja-sama.index'))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('vendor.kerja-sama.index'))
            ->assertRedirect(route('login'));
    }
}
