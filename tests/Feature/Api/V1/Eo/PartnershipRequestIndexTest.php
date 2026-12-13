<?php

namespace Tests\Feature\Api\V1\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\PermintaanKerjaSama;
use App\Models\User;
use App\Models\VendorUmkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F-08 / PBI-051: EO menerima keputusan vendor atas ajakan kerja sama.
class PartnershipRequestIndexTest extends TestCase
{
    use RefreshDatabase;

    private function eoAktif(): array
    {
        $user = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => 'EO Banyumas',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return [$user, $eo];
    }

    private function buatEvent(Eo $eo, string $nama = 'Festival Budaya'): Event
    {
        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'lokasi' => 'Purwokerto',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    public function test_eo_melihat_ajakan_beserta_keputusan_vendor(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);
        $vendor = User::factory()->vendor()->create();

        PermintaanKerjaSama::create([
            'event_id' => $event->event_id,
            'stakeholder_akun_id' => $vendor->id,
            'pesan' => 'Butuh vendor kuliner.',
            'status' => PermintaanKerjaSama::STATUS_DITOLAK,
            'tanggal_respons' => now(),
            'catatan_respons' => 'Jadwal bentrok.',
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/eo/partnership-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event.nama', 'Festival Budaya')
            ->assertJsonPath('data.0.stakeholder.nama', $vendor->name)
            ->assertJsonPath('data.0.status', PermintaanKerjaSama::STATUS_DITOLAK)
            ->assertJsonPath('data.0.catatan_respons', 'Jadwal bentrok.');
    }

    public function test_eo_tidak_melihat_ajakan_event_milik_eo_lain(): void
    {
        [$user] = $this->eoAktif();
        [, $eoLain] = $this->eoAktif();
        $eventLain = $this->buatEvent($eoLain, 'Event EO Lain');

        PermintaanKerjaSama::create([
            'event_id' => $eventLain->event_id,
            'stakeholder_akun_id' => User::factory()->vendor()->create()->id,
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/eo/partnership-requests')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_vendor_tidak_boleh_mengakses_daftar_ajakan_eo(): void
    {
        $this->actingAs(User::factory()->vendor()->create())
            ->getJson('/api/v1/eo/partnership-requests')
            ->assertForbidden();
    }

    public function test_eo_bisa_mengirim_ajakan_baru_setelah_ajakan_ditolak(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);
        $vendor = User::factory()->vendor()->create();

        VendorUmkm::create([
            'akun_id' => $vendor->id,
            'nama_usaha' => 'Katering Bu Sari',
            'nama_pemilik' => 'Sari',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        PermintaanKerjaSama::create([
            'event_id' => $event->event_id,
            'stakeholder_akun_id' => $vendor->id,
            'status' => PermintaanKerjaSama::STATUS_DITOLAK,
            'tanggal_respons' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/eo/partnership-requests', [
                'event_id' => $event->event_id,
                'stakeholder_akun_id' => $vendor->id,
                'pesan' => 'Menawarkan jadwal baru.',
            ])
            ->assertCreated();

        $this->assertSame(2, PermintaanKerjaSama::query()->count());
        $this->assertSame(
            1,
            PermintaanKerjaSama::query()
                ->where('status', PermintaanKerjaSama::STATUS_MENUNGGU)
                ->count(),
        );
    }
}
