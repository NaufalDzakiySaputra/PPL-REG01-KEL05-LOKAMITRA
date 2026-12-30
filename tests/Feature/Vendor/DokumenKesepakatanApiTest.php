<?php

namespace Tests\Feature\Api\V1\Vendor;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\PermintaanKerjaSama;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenKesepakatanApiTest extends TestCase
{
    use RefreshDatabase;

    private User $akunEo;

    private Eo $eo;

    private Event $event;

    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->akunEo = User::factory()->eo()->create();

        $this->eo = Eo::create([
            'akun_id' => $this->akunEo->id,
            'nama_eo_organisasi' => 'EO Uji Kesepakatan',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian PBI-058.',
            'tanggal_mulai' => today()->addDays(5),
            'tanggal_selesai' => today()->addDays(10),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        $this->vendor = User::factory()->vendor()->create();
    }

    private function sepakatiKerjaSama(
        User $vendor,
        Event $event
    ): void {
        PermintaanKerjaSama::create([
            'event_id' => $event->event_id,
            'stakeholder_akun_id' => $vendor->id,
            'pesan' => 'Kerja sama telah disepakati.',
            'status' => PermintaanKerjaSama::STATUS_DITERIMA,
        ]);

        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $vendor->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
            'tanggal_respons' => now(),
        ]);
    }

    private function unggah(User $vendor, Event $event)
    {
        return $this->actingAs($vendor)->postJson(
            "/api/v1/vendor/events/{$event->event_id}/dokumen-kesepakatan",
            [
                'nama_dokumen' => 'Dokumen Kesepakatan.pdf',
                'file' => UploadedFile::fake()->create(
                    'kesepakatan.pdf',
                    200,
                    'application/pdf'
                ),
            ]
        );
    }

    public function test_vendor_yang_sudah_disepakati_dapat_mengunggah_dokumen(): void
    {
        Storage::fake('local');

        $this->sepakatiKerjaSama($this->vendor, $this->event);

        $response = $this->unggah(
            $this->vendor,
            $this->event
        );

        $response->assertCreated()
            ->assertJsonPath(
                'message',
                'Dokumen kesepakatan berhasil diunggah.'
            )
            ->assertJsonPath(
                'data.nama',
                'Dokumen Kesepakatan.pdf'
            )
            ->assertJsonPath(
                'data.jenis',
                DokumenEvent::JENIS_KESEPAKATAN
            );

        $dokumen = DokumenEvent::query()->firstOrFail();

        $this->assertSame(
            $this->event->event_id,
            $dokumen->event_id
        );

        $this->assertSame(
            $this->vendor->id,
            $dokumen->pengunggah_akun_id
        );

        $this->assertSame(
            DokumenEvent::JENIS_KESEPAKATAN,
            $dokumen->jenis
        );

        Storage::disk('local')->assertExists(
            $dokumen->lokasi_file
        );
    }

    public function test_vendor_yang_belum_disepakati_tidak_dapat_mengunggah(): void
    {
        PermintaanKerjaSama::create([
            'event_id' => $this->event->event_id,
            'stakeholder_akun_id' => $this->vendor->id,
            'pesan' => 'Menunggu keputusan.',
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);

        $this->unggah($this->vendor, $this->event)
            ->assertForbidden();

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_kesepakatan_event_lain_tidak_memberikan_akses_upload(): void
    {
        $eventLain = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Pameran UMKM',
            'kategori_event' => 'Pameran',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event lainnya.',
            'tanggal_mulai' => today()->addDays(15),
            'tanggal_selesai' => today()->addDays(20),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);

        // Vendor hanya memiliki kesepakatan untuk event pertama.
        $this->sepakatiKerjaSama($this->vendor, $this->event);

        $this->unggah($this->vendor, $eventLain)
            ->assertForbidden();

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_validasi_format_dan_ukuran_dokumen_kesepakatan(): void
    {
        Storage::fake('local');

        $this->sepakatiKerjaSama($this->vendor, $this->event);

        // Format file tidak didukung.
        $this->actingAs($this->vendor)
            ->postJson(
                "/api/v1/vendor/events/{$this->event->event_id}/dokumen-kesepakatan",
                [
                    'nama_dokumen' => 'File tidak valid',
                    'file' => UploadedFile::fake()->create(
                        'dokumen.exe',
                        100,
                        'application/octet-stream'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Ukuran lebih dari 5 MB.
        $this->actingAs($this->vendor)
            ->postJson(
                "/api/v1/vendor/events/{$this->event->event_id}/dokumen-kesepakatan",
                [
                    'nama_dokumen' => 'File terlalu besar',
                    'file' => UploadedFile::fake()->create(
                        'dokumen.pdf',
                        5121,
                        'application/pdf'
                    ),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_vendor_hanya_dapat_mengunduh_dokumen_miliknya(): void
    {
        Storage::fake('local');

        $this->sepakatiKerjaSama($this->vendor, $this->event);

        $path = "dokumen-event/{$this->event->event_id}/kesepakatan/{$this->vendor->id}/kesepakatan.pdf";

        Storage::disk('local')->put($path, '%PDF-1.4 isi pengujian');

        $dokumen = DokumenEvent::create([
            'event_id' => $this->event->event_id,
            'pengunggah_akun_id' => $this->vendor->id,
            'nama_dokumen' => 'Dokumen Kesepakatan.pdf',
            'jenis' => DokumenEvent::JENIS_KESEPAKATAN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($this->vendor)
            ->get(route(
                'api.v1.vendor.events.dokumen-kesepakatan.download',
                [
                    $this->event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertOk()
            ->assertDownload('Dokumen Kesepakatan.pdf');

        $vendorLain = User::factory()->vendor()->create();

        $this->actingAs($vendorLain)
            ->get(route(
                'api.v1.vendor.events.dokumen-kesepakatan.download',
                [
                    $this->event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertForbidden();
    }

    public function test_role_selain_vendor_tidak_dapat_mengunggah_kesepakatan(): void
    {
        $this->sepakatiKerjaSama($this->vendor, $this->event);

        $this->actingAs($this->akunEo)
            ->postJson(
                "/api/v1/vendor/events/{$this->event->event_id}/dokumen-kesepakatan",
                [
                    'nama_dokumen' => 'Dokumen Kesepakatan.pdf',
                    'file' => UploadedFile::fake()->create(
                        'kesepakatan.pdf',
                        100,
                        'application/pdf'
                    ),
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseCount('dokumen_event', 0);
    }
}
