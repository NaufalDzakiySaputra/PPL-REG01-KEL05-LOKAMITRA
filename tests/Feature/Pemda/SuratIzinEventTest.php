<?php

namespace Tests\Feature\Pemda;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuratIzinEventTest extends TestCase
{
    use RefreshDatabase;

    private function buatEo(): array
    {
        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Uji Surat Izin',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return [$akunEo, $eo];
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
            'deskripsi' => 'Event pengujian PBI-057.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    public function test_pemda_dapat_mengunggah_surat_izin_ke_event_terkait(): void
    {
        Storage::fake('local');

        [, $eo] = $this->buatEo();
        $event = $this->buatEvent($eo);
        $pemda = User::factory()->pemda()->create();

        $response = $this->actingAs($pemda)->postJson(
            "/api/v1/pemda/events/{$event->event_id}/surat-izin",
            [
                'nama_dokumen' => 'Surat Izin Kegiatan.pdf',
                'file' => UploadedFile::fake()->create(
                    'surat-izin.pdf',
                    200,
                    'application/pdf'
                ),
            ]
        );

        $response->assertCreated()
            ->assertJsonPath(
                'message',
                'Surat izin berhasil diunggah dan tersimpan.'
            )
            ->assertJsonPath(
                'data.nama',
                'Surat Izin Kegiatan.pdf'
            )
            ->assertJsonPath(
                'data.jenis',
                DokumenEvent::JENIS_SURAT_IZIN
            );

        $dokumen = DokumenEvent::query()->firstOrFail();

        $this->assertSame(
            $event->event_id,
            $dokumen->event_id
        );

        $this->assertSame(
            $pemda->id,
            $dokumen->pengunggah_akun_id
        );

        $this->assertSame(
            DokumenEvent::JENIS_SURAT_IZIN,
            $dokumen->jenis
        );

        Storage::disk('local')->assertExists(
            $dokumen->lokasi_file
        );
    }

    public function test_role_selain_pemda_tidak_dapat_mengunggah_surat_izin(): void
    {
        [, $eo] = $this->buatEo();
        $event = $this->buatEvent($eo);

        $vendor = User::factory()->vendor()->create();

        $this->actingAs($vendor)
            ->postJson(
                "/api/v1/pemda/events/{$event->event_id}/surat-izin",
                [
                    'nama_dokumen' => 'Surat Izin Kegiatan.pdf',
                    'file' => UploadedFile::fake()->create(
                        'surat-izin.pdf',
                        100,
                        'application/pdf'
                    ),
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_validasi_format_dan_ukuran_surat_izin(): void
    {
        [, $eo] = $this->buatEo();
        $event = $this->buatEvent($eo);
        $pemda = User::factory()->pemda()->create();

        // Format file tidak didukung.
        $this->actingAs($pemda)
            ->postJson(
                "/api/v1/pemda/events/{$event->event_id}/surat-izin",
                [
                    'nama_dokumen' => 'File tidak didukung',
                    'file' => UploadedFile::fake()->create(
                        'surat.exe',
                        100,
                        'application/octet-stream'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Ukuran lebih dari 5 MB.
        $this->actingAs($pemda)
            ->postJson(
                "/api/v1/pemda/events/{$event->event_id}/surat-izin",
                [
                    'nama_dokumen' => 'File terlalu besar',
                    'file' => UploadedFile::fake()->create(
                        'surat.pdf',
                        5121,
                        'application/pdf'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_surat_izin_dapat_diakses_dan_diunduh_eo_pemilik_event(): void
    {
        Storage::fake('local');

        [$akunEo, $eo] = $this->buatEo();
        $event = $this->buatEvent($eo);

        $path = "dokumen-event/{$event->event_id}/surat-izin/surat-izin.pdf";

        Storage::disk('local')->put(
            $path,
            '%PDF-1.4 isi surat izin uji'
        );

        $dokumen = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => User::factory()->pemda()->create()->id,
            'nama_dokumen' => 'Surat Izin Kegiatan.pdf',
            'jenis' => DokumenEvent::JENIS_SURAT_IZIN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        // Surat izin tampil pada halaman detail EO pemilik event.
        $this->actingAs($akunEo)
            ->get(route('eo.events.show', $event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->where(
                    'event.surat_izin.0.id',
                    $dokumen->dokumen_event_id
                )
                ->where(
                    'event.surat_izin.0.nama',
                    'Surat Izin Kegiatan.pdf'
                )
                ->where(
                    'event.surat_izin.0.unduh_url',
                    route(
                        'eo.events.surat-izin.download',
                        [
                            $event->event_id,
                            $dokumen->dokumen_event_id,
                        ],
                        false
                    )
                ));

        // EO pemilik dapat mengunduh surat izin.
        $this->actingAs($akunEo)
            ->get(route(
                'eo.events.surat-izin.download',
                [
                    $event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertOk()
            ->assertDownload('Surat Izin Kegiatan.pdf');
    }

    public function test_eo_lain_tidak_dapat_mengunduh_surat_izin_event(): void
    {
        Storage::fake('local');

        [, $eoPemilik] = $this->buatEo();
        [$akunEoLain] = $this->buatEo();

        $event = $this->buatEvent($eoPemilik);

        $path = "dokumen-event/{$event->event_id}/surat-izin/surat-izin.pdf";

        Storage::disk('local')->put(
            $path,
            '%PDF-1.4 isi surat izin uji'
        );

        $dokumen = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => User::factory()->pemda()->create()->id,
            'nama_dokumen' => 'Surat Izin Kegiatan.pdf',
            'jenis' => DokumenEvent::JENIS_SURAT_IZIN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($akunEoLain)
            ->get(route(
                'eo.events.surat-izin.download',
                [
                    $event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertForbidden();
    }

    public function test_surat_izin_tidak_dapat_diunduh_melalui_route_publik(): void
    {
        Storage::fake('local');

        [, $eo] = $this->buatEo();
        $event = $this->buatEvent($eo);

        $path = "dokumen-event/{$event->event_id}/surat-izin/surat-izin.pdf";

        Storage::disk('local')->put(
            $path,
            '%PDF-1.4 isi surat izin uji'
        );

        $dokumen = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => User::factory()->pemda()->create()->id,
            'nama_dokumen' => 'Surat Izin Kegiatan.pdf',
            'jenis' => DokumenEvent::JENIS_SURAT_IZIN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        $this->get(route(
            'events.dokumen',
            [
                $event->event_id,
                $dokumen->dokumen_event_id,
            ]
        ))->assertNotFound();
    }
}
