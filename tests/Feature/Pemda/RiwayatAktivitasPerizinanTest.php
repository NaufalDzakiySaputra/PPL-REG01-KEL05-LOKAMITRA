<?php

namespace Tests\Feature\Pemda;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatAktivitasPerizinanTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(): Event
    {
        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Pengujian PBI-084',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(10),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-084.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function hubungkanPemda(User $pemda, Event $event): void
    {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $pemda->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
        ]);
    }

    private function buatDokumen(
        Event $event,
        User $pemda,
        string $jenis,
        string $nama,
        string $waktu
    ): DokumenEvent {
        return DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $pemda->id,
            'nama_dokumen' => $nama,
            'jenis' => $jenis,
            'lokasi_file' => 'dokumen-event/pengujian/'.$nama,
            'tanggal_upload' => $waktu,
        ]);
    }

    public function test_pemda_dapat_melihat_riwayat_perizinan_event_yang_ditangani(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $this->hubungkanPemda($pemda, $event);

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Permohonan Izin.pdf',
            now()->subDays(2)->toDateTimeString()
        );

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_SURAT_IZIN,
            'Surat Izin.pdf',
            now()->toDateTimeString()
        );

        $response = $this->actingAs($pemda)
            ->getJson('/api/v1/pemda/riwayat-aktivitas');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'jenis' => 'permohonan_izin_diunggah',
            ])
            ->assertJsonFragment([
                'jenis' => 'surat_izin_diunggah',
            ]);
    }

    public function test_pemda_tidak_dapat_melihat_riwayat_event_yang_bukan_kewenangannya(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $response = $this->actingAs($pemda)
            ->getJson(
                '/api/v1/pemda/riwayat-aktivitas?event_id='.$event->event_id
            );

        $response->assertNotFound();
    }

    public function test_pemda_hanya_mendapatkan_riwayat_event_yang_terhubung_dengannya(): void
    {
        $pemda = User::factory()->pemda()->create();

        $eventMilikPemda = $this->buatEvent();
        $eventLain = $this->buatEvent();

        $this->hubungkanPemda($pemda, $eventMilikPemda);

        $this->buatDokumen(
            $eventMilikPemda,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Dokumen Milik Pemda.pdf',
            now()->toDateTimeString()
        );

        $akunLain = User::factory()->eo()->create();

        $this->buatDokumen(
            $eventLain,
            $akunLain,
            DokumenEvent::JENIS_SURAT_IZIN,
            'Dokumen Event Lain.pdf',
            now()->toDateTimeString()
        );

        $response = $this->actingAs($pemda)
            ->getJson('/api/v1/pemda/riwayat-aktivitas');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'event_id' => $eventMilikPemda->event_id,
            ])
            ->assertJsonMissing([
                'event_id' => $eventLain->event_id,
            ]);
    }

    public function test_role_selain_pemda_tidak_dapat_mengakses_riwayat(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->actingAs($vendor)
            ->getJson('/api/v1/pemda/riwayat-aktivitas')
            ->assertForbidden();
    }

    public function test_pemda_dapat_mencari_riwayat_aktivitas(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $this->hubungkanPemda($pemda, $event);

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_SURAT_IZIN,
            'Surat Izin Festival.pdf',
            now()->toDateTimeString()
        );

        $response = $this->actingAs($pemda)
            ->getJson('/api/v1/pemda/riwayat-aktivitas?q=surat');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'jenis' => 'surat_izin_diunggah',
            ]);
    }
}