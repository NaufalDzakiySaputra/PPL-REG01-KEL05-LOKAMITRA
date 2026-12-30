<?php

namespace Tests\Feature\Api\V1\Eo;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermohonanIzinApiTest extends TestCase
{
    use RefreshDatabase;

    private function eoAktif(): array
    {
        $user = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $user->id,
            'nama_eo_organisasi' => 'EO Uji Permohonan Izin',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return [$user, $eo];
    }

    private function buatEvent(Eo $eo): Event
    {
        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(10),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event untuk pengujian PBI-056.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    public function test_eo_pemilik_dapat_mengunggah_permohonan_izin(): void
    {
        Storage::fake('local');

        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $response = $this->actingAs($user)->postJson(
            "/api/v1/eo/events/{$event->event_id}/permohonan-izin",
            [
                'nama_dokumen' => 'Surat Permohonan Izin.pdf',
                'file' => UploadedFile::fake()->create(
                    'permohonan.pdf',
                    200,
                    'application/pdf'
                ),
            ]
        );

        $response->assertCreated()
            ->assertJsonPath(
                'message',
                'Berkas permohonan izin berhasil diunggah.'
            )
            ->assertJsonPath(
                'data.nama',
                'Surat Permohonan Izin.pdf'
            )
            ->assertJsonPath(
                'data.jenis',
                DokumenEvent::JENIS_PERMOHONAN_IZIN
            );

        $dokumen = DokumenEvent::query()->firstOrFail();

        $this->assertSame(
            $event->event_id,
            $dokumen->event_id
        );

        $this->assertSame(
            $user->id,
            $dokumen->pengunggah_akun_id
        );

        $this->assertSame(
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            $dokumen->jenis
        );

        Storage::disk('local')->assertExists(
            $dokumen->lokasi_file
        );
    }

    public function test_eo_lain_tidak_dapat_mengunggah_permohonan_izin(): void
    {
        [, $eoPemilik] = $this->eoAktif();
        [$akunLain] = $this->eoAktif();

        $event = $this->buatEvent($eoPemilik);

        $this->actingAs($akunLain)
            ->postJson(
                "/api/v1/eo/events/{$event->event_id}/permohonan-izin",
                [
                    'nama_dokumen' => 'Surat Permohonan Izin.pdf',
                    'file' => UploadedFile::fake()->create(
                        'permohonan.pdf',
                        100,
                        'application/pdf'
                    ),
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_validasi_format_dan_ukuran_file_permohonan_izin(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        // Format file tidak didukung.
        $this->actingAs($user)
            ->postJson(
                "/api/v1/eo/events/{$event->event_id}/permohonan-izin",
                [
                    'nama_dokumen' => 'File tidak didukung',
                    'file' => UploadedFile::fake()->create(
                        'program.exe',
                        100,
                        'application/octet-stream'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Ukuran file melebihi 5 MB.
        $this->actingAs($user)
            ->postJson(
                "/api/v1/eo/events/{$event->event_id}/permohonan-izin",
                [
                    'nama_dokumen' => 'File terlalu besar',
                    'file' => UploadedFile::fake()->create(
                        'besar.pdf',
                        5121,
                        'application/pdf'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_permohonan_izin_terpisah_dari_dokumen_publik(): void
    {
        Storage::fake('local');

        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson(
                "/api/v1/eo/events/{$event->event_id}/permohonan-izin",
                [
                    'nama_dokumen' => 'Surat Permohonan Izin.pdf',
                    'file' => UploadedFile::fake()->create(
                        'permohonan.pdf',
                        100,
                        'application/pdf'
                    ),
                ]
            )
            ->assertCreated();

        // EO melihat jenis berkas melalui endpoint khususnya.
        $this->actingAs($user)
            ->getJson(
                "/api/v1/eo/events/{$event->event_id}/informasi-publik"
            )
            ->assertOk()
            ->assertJsonCount(0, 'data.dokumen')
            ->assertJsonCount(1, 'data.permohonan_izin')
            ->assertJsonPath(
                'data.permohonan_izin.0.jenis',
                DokumenEvent::JENIS_PERMOHONAN_IZIN
            );

        // Pengunjung umum tidak menerima berkas izin.
        $this->getJson("/api/v1/events/{$event->event_id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.dokumen');

        $dokumen = DokumenEvent::query()->firstOrFail();

        // Endpoint download publik tidak boleh memberikan dokumen izin.
        $this->get(
            route('events.dokumen', [
                $event->event_id,
                $dokumen->dokumen_event_id,
            ])
        )->assertNotFound();
    }

    public function test_endpoint_dokumen_umum_menolak_jenis_permohonan_izin(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->postJson(
                "/api/v1/eo/events/{$event->event_id}/dokumen",
                [
                    'nama_dokumen' => 'Tidak boleh lewat endpoint umum',
                    'jenis' => DokumenEvent::JENIS_PERMOHONAN_IZIN,
                    'file' => UploadedFile::fake()->create(
                        'permohonan.pdf',
                        100,
                        'application/pdf'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis']);
    }
}
