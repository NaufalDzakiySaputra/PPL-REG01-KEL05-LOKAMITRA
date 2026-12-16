<?php

namespace Tests\Feature\Api\V1\Media;

use App\Models\Admin;
use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class MateriPromosiApiTest extends TestCase
{
    use RefreshDatabase;

    private User $akunEo;

    private Eo $eo;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->akunEo = User::factory()->eo()->create();

        $this->eo = Eo::create([
            'akun_id' => $this->akunEo->id,
            'nama_eo_organisasi' => 'EO Pengujian Promosi',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian PBI-060.',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(5),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function buatEventLain(string $status = Event::STATUS_DIPUBLIKASIKAN): Event
    {
        return Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Pameran UMKM',
            'kategori_event' => 'Pameran',
            'lokasi' => 'Banyumas',
            'deskripsi' => 'Event pembanding.',
            'tanggal_mulai' => today()->addDays(2),
            'tanggal_selesai' => today()->addDays(7),
            'status_event' => $status,
        ]);
    }

    private function jadikanPeserta(
        User $akun,
        ?Event $event = null,
        string $status = KeanggotaanEvent::STATUS_DITERIMA
    ): void {
        KeanggotaanEvent::create([
            'event_id' => ($event ?? $this->event)->event_id,
            'akun_id' => $akun->id,
            'status_keanggotaan' => $status,
            'tanggal_bergabung' => now(),
            'tanggal_respons' => now(),
        ]);
    }

    private function unggah(User $user, array $override = [], ?Event $event = null)
    {
        $target = $event ?? $this->event;

        return $this->actingAs($user)->postJson(
            "/api/v1/eo/events/{$target->event_id}/materi-promosi",
            array_merge([
                'nama_dokumen' => 'Press Kit Festival 2026.pdf',
                'file' => UploadedFile::fake()->createWithContent(
                    'press-kit.pdf',
                    '%PDF-1.4 materi promosi festival'
                ),
            ], $override)
        );
    }

    public function test_eo_pemilik_berhasil_mengunggah_materi_promosi(): void
    {
        $response = $this->unggah($this->akunEo);

        $response->assertCreated()
            ->assertJsonPath('message', 'Materi promosi berhasil diunggah.')
            ->assertJsonPath('data.nama', 'Press Kit Festival 2026.pdf')
            ->assertJsonPath('data.jenis', DokumenEvent::JENIS_MATERI_PROMOSI);

        $dokumen = DokumenEvent::query()->firstOrFail();

        $this->assertSame($this->event->event_id, $dokumen->event_id);
        $this->assertSame($this->akunEo->id, $dokumen->pengunggah_akun_id);
        $this->assertSame(DokumenEvent::JENIS_MATERI_PROMOSI, $dokumen->jenis);

        Storage::disk('local')->assertExists($dokumen->lokasi_file);
    }

    public function test_eo_lain_dan_non_eo_tidak_dapat_mengunggah_materi_promosi(): void
    {
        $this->postJson(
            "/api/v1/eo/events/{$this->event->event_id}/materi-promosi",
            [
                'nama_dokumen' => 'Materi Tamu.pdf',
                'file' => UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf'),
            ]
        )->assertUnauthorized();

        $eoLain = User::factory()->eo()->create();
        Eo::create([
            'akun_id' => $eoLain->id,
            'nama_eo_organisasi' => 'EO Lain',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->unggah($eoLain)->assertForbidden();

        foreach ([
            User::factory()->media()->create(),
            User::factory()->vendor()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->admin()->create(),
            User::factory()->pengunjung()->create(),
        ] as $pengguna) {
            $this->unggah($pengguna)->assertForbidden();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_eo_tidak_dapat_mengunggah_saat_event_ditutup_atau_diarsipkan(): void
    {
        foreach ([Event::STATUS_DITUTUP, Event::STATUS_DIARSIPKAN] as $status) {
            $event = $this->buatEventLain($status);
            $this->unggah($this->akunEo, [], $event)->assertForbidden();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_file_dan_nama_materi_promosi_divalidasi(): void
    {
        $this->unggah($this->akunEo, ['nama_dokumen' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_dokumen']);

        $this->unggah($this->akunEo, [
            'file' => UploadedFile::fake()->create('materi.exe', 100, 'application/octet-stream'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->unggah($this->akunEo, [
            'file' => UploadedFile::fake()->create('materi.pdf', 5121, 'application/pdf'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_kegagalan_penyimpanan_file_dan_database_ditangani_dengan_bersih(): void
    {
        DokumenEvent::creating(function (): void {
            throw new RuntimeException('Simulasi gagal menyimpan metadata.');
        });

        try {
            $this->unggah($this->akunEo)->assertStatus(500);
        } finally {
            DokumenEvent::flushEventListeners();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
        $this->assertSame([], Storage::disk('local')->allFiles("dokumen-event/{$this->event->event_id}/materi-promosi"));
    }

    public function test_kegagalan_store_file_mengembalikan_500_tanpa_metadata(): void
    {
        $mockDisk = Mockery::mock(FilesystemAdapter::class);
        $mockDisk->shouldReceive('putFileAs')->andReturn(false);

        Storage::shouldReceive('disk')->with('local')->andReturn($mockDisk);

        $response = $this->unggah($this->akunEo);

        $response->assertStatus(500)
            ->assertJsonPath('message', 'Materi promosi gagal disimpan. Silakan coba kembali.');

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_media_diterima_dapat_mengunduh_materi_promosi_dengan_isi_dan_nama_sesuai(): void
    {
        $media = User::factory()->media()->create();
        $this->jadikanPeserta($media);

        $isiBerkas = '%PDF-1.4 isi materi promosi asli';
        $uploadResponse = $this->unggah($this->akunEo, [
            'nama_dokumen' => 'Panduan Media 2026/Banyumas',
            'file' => UploadedFile::fake()->createWithContent('panduan.pdf', $isiBerkas),
        ]);

        $dokumenId = $uploadResponse->json('data.id');

        $downloadResponse = $this->actingAs($media)
            ->get("/api/v1/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download");

        // Pastikan hanya rute resmi /api/v1/media/... yang digunakan.
        $downloadResponse->assertNotFound();

        $response = $this->actingAs($media)
            ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download");

        $response->assertOk()
            ->assertDownload('Panduan Media 2026-Banyumas.pdf');

        $this->assertSame($isiBerkas, $response->streamedContent());
    }

    public function test_media_diterima_tetap_dapat_mengunduh_saat_event_ditutup_dan_diarsipkan(): void
    {
        $media = User::factory()->media()->create();
        $this->jadikanPeserta($media);

        $dokumenId = $this->unggah($this->akunEo)->json('data.id');

        foreach ([Event::STATUS_DIPUBLIKASIKAN, Event::STATUS_DITUTUP, Event::STATUS_DIARSIPKAN] as $status) {
            $this->event->update(['status_event' => $status]);

            $this->actingAs($media)
                ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download")
                ->assertDownload('Press Kit Festival 2026.pdf');
        }
    }

    public function test_media_belum_diterima_non_media_dan_tamu_ditolak_saat_download(): void
    {
        $mediaBukanAnggota = User::factory()->media()->create();
        $mediaMenunggu = User::factory()->media()->create();
        $mediaDitolak = User::factory()->media()->create();
        $this->jadikanPeserta($mediaMenunggu, null, KeanggotaanEvent::STATUS_MENUNGGU);
        $this->jadikanPeserta($mediaDitolak, null, KeanggotaanEvent::STATUS_DITOLAK);

        $dokumenId = $this->unggah($this->akunEo)->json('data.id');
        $url = "/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download";

        foreach ([$mediaBukanAnggota, $mediaMenunggu, $mediaDitolak] as $media) {
            $this->actingAs($media)->get($url)->assertNotFound();
        }

        $admin = User::factory()->admin()->create();
        Admin::create(['akun_id' => $admin->id, 'nama_admin' => 'Admin Uji']);

        $vendor = User::factory()->vendor()->create();
        $this->jadikanPeserta($vendor);

        foreach ([
            $this->akunEo,
            $vendor,
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->akademisi()->create(),
            $admin,
            User::factory()->pengunjung()->create(),
        ] as $nonMedia) {
            $this->actingAs($nonMedia)->getJson($url)->assertForbidden();
        }

        Auth::guard('web')->logout();
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_manipulasi_event_dokumen_tidak_ada_dan_file_hilang_ditolak(): void
    {
        $mediaEventA = User::factory()->media()->create();
        $mediaEventB = User::factory()->media()->create();
        $eventB = $this->buatEventLain();

        $this->jadikanPeserta($mediaEventA, $this->event);
        $this->jadikanPeserta($mediaEventB, $eventB);

        $dokumenId = $this->unggah($this->akunEo)->json('data.id');

        // Media event B mencoba akses materi event A.
        $this->actingAs($mediaEventB)
            ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download")
            ->assertNotFound();

        // Manipulasi URL: akses dokumen event A lewat ID event B.
        $this->actingAs($mediaEventB)
            ->get("/api/v1/media/events/{$eventB->event_id}/materi-promosi/{$dokumenId}/download")
            ->assertNotFound();

        // Dokumen tidak ditemukan.
        $this->actingAs($mediaEventA)
            ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/999999/download")
            ->assertNotFound();

        // File hilang di storage.
        $dokumen = DokumenEvent::query()->findOrFail($dokumenId);
        Storage::disk('local')->delete($dokumen->lokasi_file);

        $this->actingAs($mediaEventA)
            ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenId}/download")
            ->assertNotFound();
    }

    public function test_materi_promosi_terpisah_dari_jenis_dokumen_lain(): void
    {
        $media = User::factory()->media()->create();
        $this->jadikanPeserta($media);

        $materiId = $this->unggah($this->akunEo)->json('data.id');

        foreach ([
            DokumenEvent::JENIS_DOKUMEN,
            DokumenEvent::JENIS_LAYOUT,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            DokumenEvent::JENIS_SURAT_IZIN,
            DokumenEvent::JENIS_KESEPAKATAN,
            DokumenEvent::JENIS_KAJIAN,
        ] as $jenis) {
            $path = "dokumen-event/{$this->event->event_id}/{$jenis}.pdf";
            Storage::disk('local')->put($path, '%PDF-1.4 isi');

            $dokumenLain = DokumenEvent::create([
                'event_id' => $this->event->event_id,
                'pengunggah_akun_id' => $this->akunEo->id,
                'nama_dokumen' => "{$jenis}.pdf",
                'jenis' => $jenis,
                'lokasi_file' => $path,
                'tanggal_upload' => now(),
            ]);

            $this->actingAs($media)
                ->get("/api/v1/media/events/{$this->event->event_id}/materi-promosi/{$dokumenLain->dokumen_event_id}/download")
                ->assertNotFound();
        }

        // Informasi publik EO memisahkan materi promosi dari dokumen publik & permohonan izin.
        $this->actingAs($this->akunEo)
            ->getJson("/api/v1/eo/events/{$this->event->event_id}/informasi-publik")
            ->assertOk()
            ->assertJsonCount(2, 'data.dokumen')
            ->assertJsonCount(1, 'data.materi_promosi')
            ->assertJsonPath('data.materi_promosi.0.jenis', DokumenEvent::JENIS_MATERI_PROMOSI);

        // Pengunjung umum & rute publik tidak menerima atau mengunduh materi promosi.
        $this->getJson("/api/v1/events/{$this->event->event_id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.dokumen');

        $this->get(route('events.dokumen', [$this->event->event_id, $materiId]))
            ->assertNotFound();
    }
}
