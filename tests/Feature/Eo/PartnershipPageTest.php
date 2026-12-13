<?php

namespace Tests\Feature\Eo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-08 / PBI-051: halaman keputusan kerja sama untuk EO.
class PartnershipPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_eo_membuka_halaman_kerja_sama(): void
    {
        $this->actingAs(User::factory()->eo()->create())
            ->get(route('eo.kerja-sama.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/kerja-sama/Index')
                ->where('menu.items.3.label', 'Kerja Sama')
                ->where('menu.items.3.href', '/eo/kerja-sama'));
    }

    public function test_peran_selain_eo_tidak_boleh_membuka_halaman(): void
    {
        foreach ([
            User::factory()->vendor()->create(),
            User::factory()->media()->create(),
            User::factory()->admin()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('eo.kerja-sama.index'))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('eo.kerja-sama.index'))
            ->assertRedirect(route('login'));
    }
}
