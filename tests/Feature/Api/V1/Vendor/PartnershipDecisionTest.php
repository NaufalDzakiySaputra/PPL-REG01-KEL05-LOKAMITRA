<?php

namespace Tests\Feature\Api\V1\Vendor;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Notifikasi;
use App\Models\PermintaanKerjaSama;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F-08 / PBI-051: vendor menerima atau menolak ajakan kerja sama EO.
class PartnershipDecisionTest extends TestCase
{
    use RefreshDatabase;

    private User $akunEo;

    private Eo $eo;

    private Event $event;

    private User $vendor;

    private PermintaanKerjaSama $permintaan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->akunEo = User::factory()->eo()->create();
        $this->eo = Eo::create([
            'akun_id' => $this->akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya',
            'kategori_event' => 'Festival Budaya',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event uji kerja sama.',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(6)->toDateString(),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        $this->vendor = User::factory()->vendor()->create();

        $this->permintaan = PermintaanKerjaSama::create([
            'event_id' => $this->event->event_id,
            'stakeholder_akun_id' => $this->vendor->id,
            'pesan' => 'Kami butuh vendor kuliner untuk acara ini.',
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);
    }

    private function putuskan(string $keputusan, ?string $catatan = null)
    {
        return $this->actingAs($this->vendor)->patchJson(
            "/api/v1/vendor/partnership-requests/{$this->permintaan->id}/keputusan",
            array_filter([
                'keputusan' => $keputusan,
                'catatan' => $catatan,
            ], fn ($value) => $value !== null),
        );
    }

    public function test_vendor_menerima_ajakan_mengubah_status_dan_membuat_keanggotaan(): void
    {
        $this->putuskan('terima', 'Siap berkolaborasi.')
            ->assertOk()
            ->assertJsonPath('data.status', PermintaanKerjaSama::STATUS_DITERIMA)
            ->assertJsonPath('data.keanggotaan.status', KeanggotaanEvent::STATUS_DITERIMA);

        $this->permintaan->refresh();
        $this->assertSame(PermintaanKerjaSama::STATUS_DITERIMA, $this->permintaan->status);
        $this->assertNotNull($this->permintaan->tanggal_respons);
        $this->assertSame('Siap berkolaborasi.', $this->permintaan->catatan_respons);

        $keanggotaan = KeanggotaanEvent::query()
            ->where('event_id', $this->event->event_id)
            ->where('akun_id', $this->vendor->id)
            ->firstOrFail();

        $this->assertSame(KeanggotaanEvent::STATUS_DITERIMA, $keanggotaan->status_keanggotaan);
        $this->assertNotNull($keanggotaan->tanggal_bergabung);
        $this->assertNotNull($keanggotaan->tanggal_respons);
        $this->assertSame($this->permintaan->pesan, $keanggotaan->pesan_pengajuan);

        $notifikasi = Notifikasi::query()
            ->where('akun_id', $this->akunEo->id)
            ->firstOrFail();

        $this->assertStringContainsString('menerima', $notifikasi->isi_notifikasi);
        $this->assertSame('belum_dibaca', $notifikasi->status_baca);
    }

    public function test_vendor_menolak_membuat_keanggotaan_ditolak_tanpa_tanggal_bergabung(): void
    {
        $this->putuskan('tolak', 'Jadwal bentrok.')
            ->assertOk()
            ->assertJsonPath('data.status', PermintaanKerjaSama::STATUS_DITOLAK)
            ->assertJsonPath('data.keanggotaan.status', KeanggotaanEvent::STATUS_DITOLAK);

        $keanggotaan = KeanggotaanEvent::query()
            ->where('event_id', $this->event->event_id)
            ->where('akun_id', $this->vendor->id)
            ->firstOrFail();

        $this->assertSame(KeanggotaanEvent::STATUS_DITOLAK, $keanggotaan->status_keanggotaan);
        $this->assertNull($keanggotaan->tanggal_bergabung);
        $this->assertNotNull($keanggotaan->tanggal_respons);

        $notifikasi = Notifikasi::query()->where('akun_id', $this->akunEo->id)->firstOrFail();
        $this->assertStringContainsString('menolak', $notifikasi->isi_notifikasi);
        $this->assertStringContainsString('Jadwal bentrok.', $notifikasi->isi_notifikasi);
    }

    public function test_penolakan_tidak_menurunkan_keanggotaan_yang_sudah_diterima(): void
    {
        KeanggotaanEvent::create([
            'event_id' => $this->event->event_id,
            'akun_id' => $this->vendor->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now()->subDay(),
            'tanggal_respons' => now()->subDay(),
        ]);

        $this->putuskan('tolak')->assertOk();

        $this->assertSame(
            KeanggotaanEvent::STATUS_DITERIMA,
            KeanggotaanEvent::query()
                ->where('event_id', $this->event->event_id)
                ->where('akun_id', $this->vendor->id)
                ->value('status_keanggotaan'),
        );
    }

    public function test_vendor_lain_tidak_boleh_memutuskan_ajakan(): void
    {
        $vendorLain = User::factory()->vendor()->create();

        $this->actingAs($vendorLain)
            ->patchJson("/api/v1/vendor/partnership-requests/{$this->permintaan->id}/keputusan", [
                'keputusan' => 'terima',
            ])
            ->assertForbidden();

        $this->assertSame(
            PermintaanKerjaSama::STATUS_MENUNGGU,
            $this->permintaan->fresh()->status,
        );
    }

    public function test_ajakan_yang_sudah_diputuskan_tidak_bisa_diputuskan_ulang(): void
    {
        $this->permintaan->update(['status' => PermintaanKerjaSama::STATUS_DITERIMA]);

        $this->putuskan('tolak')->assertUnprocessable();

        $this->assertSame(
            PermintaanKerjaSama::STATUS_DITERIMA,
            $this->permintaan->fresh()->status,
        );
    }

    public function test_keputusan_harus_terima_atau_tolak(): void
    {
        $this->putuskan('mungkin')->assertUnprocessable();
    }

    public function test_vendor_hanya_melihat_ajakan_miliknya(): void
    {
        $vendorLain = User::factory()->vendor()->create();
        PermintaanKerjaSama::create([
            'event_id' => $this->event->event_id,
            'stakeholder_akun_id' => $vendorLain->id,
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->vendor)
            ->getJson('/api/v1/vendor/partnership-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->permintaan->id);

        $this->actingAs($this->vendor)
            ->getJson('/api/v1/vendor/partnership-requests?status=menunggu')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->vendor)
            ->getJson('/api/v1/vendor/partnership-requests?status=diterima')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_peran_selain_vendor_tidak_boleh_mengakses_api(): void
    {
        foreach ([
            User::factory()->eo()->create(),
            User::factory()->admin()->create(),
            User::factory()->pemda()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->getJson('/api/v1/vendor/partnership-requests')
                ->assertForbidden();
        }
    }
}
