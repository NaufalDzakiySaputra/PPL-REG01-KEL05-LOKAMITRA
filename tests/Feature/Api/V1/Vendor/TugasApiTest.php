<?php

namespace Tests\Feature\Api\V1\Vendor;

use App\Models\Eo;
use App\Models\Event;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F-10 / PBI-062: Vendor memperbarui status tugas operasional.
class TugasApiTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;

    private Tugas $tugas;

    protected function setUp(): void
    {
        parent::setUp();

        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya',
            'kategori_event' => 'Festival Budaya',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian tugas.',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        $this->vendor = User::factory()->vendor()->create();

        $this->tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $this->vendor->id,
            'judul' => 'Penyediaan Konsumsi',
            'deskripsi' => 'Menyiapkan konsumsi acara.',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);
    }

    private function perbaruiStatus(string $status)
    {
        return $this->actingAs($this->vendor)->patchJson(
            "/api/v1/vendor/tugas/{$this->tugas->tugas_id}/status",
            ['status_tugas' => $status],
        );
    }

    public function test_vendor_dapat_memperbarui_status_tugas_miliknya(): void
    {
        $this->perbaruiStatus(Tugas::STATUS_BERJALAN)
            ->assertOk()
            ->assertJsonPath('data.status_tugas', Tugas::STATUS_BERJALAN);

        $this->assertSame(
            Tugas::STATUS_BERJALAN,
            $this->tugas->fresh()->status_tugas,
        );
    }

    public function test_vendor_dapat_menyelesaikan_tugas(): void
    {
        $this->perbaruiStatus(Tugas::STATUS_SELESAI)
            ->assertOk();

        $this->assertSame(
            Tugas::STATUS_SELESAI,
            $this->tugas->fresh()->status_tugas,
        );
    }

    public function test_vendor_lain_tidak_boleh_mengubah_tugas(): void
    {
        $vendorLain = User::factory()->vendor()->create();

        $this->actingAs($vendorLain)
            ->patchJson(
                "/api/v1/vendor/tugas/{$this->tugas->tugas_id}/status",
                ['status_tugas' => Tugas::STATUS_SELESAI],
            )
            ->assertForbidden();

        $this->assertSame(
            Tugas::STATUS_BELUM,
            $this->tugas->fresh()->status_tugas,
        );
    }

    public function test_status_tugas_harus_valid(): void
    {
        $this->perbaruiStatus('dibatalkan')
            ->assertUnprocessable();

        $this->assertSame(
            Tugas::STATUS_BELUM,
            $this->tugas->fresh()->status_tugas,
        );
    }

    public function test_status_tugas_wajib_diisi(): void
    {
        $this->actingAs($this->vendor)
            ->patchJson("/api/v1/vendor/tugas/{$this->tugas->tugas_id}/status", [])
            ->assertUnprocessable();
    }
}
