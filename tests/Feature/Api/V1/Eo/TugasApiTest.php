<?php

namespace Tests\Feature\Api\V1\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Tugas;
use App\Models\User;
use App\Models\VendorUmkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TugasApiTest extends TestCase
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

    private function vendorDiterima(Event $event): User
    {
        $vendor = User::factory()->vendor()->create();

        VendorUmkm::create([
            'akun_id' => $vendor->id,
            'nama_usaha' => 'Katering Bu Sari',
            'nama_pemilik' => 'Sari',
            'status_verifikasi' => VendorUmkm::STATUS_DISETUJUI,
        ]);

        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $vendor->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
        ]);

        return $vendor;
    }
public function test_eo_berhasil_membuat_tugas_untuk_stakeholder_event(): void
{
    [$user, $eo] = $this->eoAktif();
    $event = $this->buatEvent($eo);
    $vendor = $this->vendorDiterima($event);

    $this->actingAs($user)
        ->postJson('/api/v1/eo/tugas', [
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Menyiapkan konsumsi acara',
            'deskripsi' => 'Menyiapkan konsumsi untuk panitia.',
            'tanggal_deadline' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'Tugas berhasil dibuat.')
        ->assertJsonPath('data.judul', 'Menyiapkan konsumsi acara')
        ->assertJsonPath('data.event.nama', 'Festival Budaya')
        ->assertJsonPath('data.penerima.id', $vendor->id)
        ->assertJsonPath('data.status', Tugas::STATUS_BELUM);

    $this->assertDatabaseHas('tugas', [
        'event_id' => $event->event_id,
        'penerima_akun_id' => $vendor->id,
        'judul' => 'Menyiapkan konsumsi acara',
        'status_tugas' => Tugas::STATUS_BELUM,
    ]);
}
public function test_eo_hanya_melihat_tugas_dari_event_miliknya(): void
{
    [$user, $eo] = $this->eoAktif();
    [, $eoLain] = $this->eoAktif();

    $eventSaya = $this->buatEvent($eo, 'Festival Saya');
    $eventLain = $this->buatEvent($eoLain, 'Festival EO Lain');

    $vendorSaya = $this->vendorDiterima($eventSaya);
    $vendorLain = $this->vendorDiterima($eventLain);

    Tugas::create([
        'event_id' => $eventSaya->event_id,
        'penerima_akun_id' => $vendorSaya->id,
        'judul' => 'Tugas milik saya',
        'tanggal_deadline' => now()->addDays(3),
        'status_tugas' => Tugas::STATUS_BELUM,
    ]);

    Tugas::create([
        'event_id' => $eventLain->event_id,
        'penerima_akun_id' => $vendorLain->id,
        'judul' => 'Tugas milik EO lain',
        'tanggal_deadline' => now()->addDays(3),
        'status_tugas' => Tugas::STATUS_BELUM,
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/eo/tugas')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.judul', 'Tugas milik saya')
        ->assertJsonMissing(['judul' => 'Tugas milik EO lain']);
}
public function test_eo_tidak_bisa_memberikan_tugas_kepada_anggota_yang_belum_diterima(): void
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

    KeanggotaanEvent::create([
        'event_id' => $event->event_id,
        'akun_id' => $vendor->id,
        'status_keanggotaan' => KeanggotaanEvent::STATUS_MENUNGGU,
    ]);

    $this->actingAs($user)
        ->postJson('/api/v1/eo/tugas', [
            'event_id' => $event->event_id,
            'penerima_akun_id' => $vendor->id,
            'judul' => 'Menyiapkan konsumsi acara',
            'deskripsi' => 'Menyiapkan konsumsi untuk panitia.',
            'tanggal_deadline' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('penerima_akun_id');

    $this->assertDatabaseCount('tugas', 0);
}
public function test_eo_melihat_status_tugas_terbaru_setelah_vendor_memperbaruinya(): void
{
    [$user, $eo] = $this->eoAktif();
    $event = $this->buatEvent($eo);
    $vendor = $this->vendorDiterima($event);

    $tugas = Tugas::create([
        'event_id' => $event->event_id,
        'penerima_akun_id' => $vendor->id,
        'judul' => 'Menyiapkan konsumsi acara',
        'tanggal_deadline' => now()->addDays(3),
        'status_tugas' => Tugas::STATUS_BELUM,
    ]);

    $this->actingAs($vendor)
        ->patchJson("/api/v1/vendor/tugas/{$tugas->tugas_id}/status", [
            'status_tugas' => Tugas::STATUS_BERJALAN,
        ])
        ->assertOk()
        ->assertJsonPath('data.status_tugas', Tugas::STATUS_BERJALAN);

    $this->actingAs($user)
        ->getJson('/api/v1/eo/tugas')
        ->assertOk()
        ->assertJsonPath('data.data.0.status', Tugas::STATUS_BERJALAN);
}
}
