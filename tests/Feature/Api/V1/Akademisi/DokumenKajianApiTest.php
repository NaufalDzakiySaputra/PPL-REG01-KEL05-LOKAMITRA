<?php

namespace Tests\Feature\Api\V1\Akademisi;

use App\Models\Admin;
use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenKajianApiTest extends TestCase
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
            'nama_eo_organisasi' => 'EO Pengujian',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya',
            'kategori_event' => 'Festival',
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian PBI-059.',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(5),
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function buatEventLain(string $status = Event::STATUS_DIPUBLIKASIKAN): Event
    {
        return Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Event Lainnya',
            'kategori_event' => 'Festival',
            'lokasi' => 'Banyumas',
            'deskripsi' => 'Event pembanding.',
            'tanggal_mulai' => today()->addDays(2),
            'tanggal_selesai' => today()->addDays(6),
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
            "/api/v1/akademisi/events/{$target->event_id}/dokumen-kajian",
            array_merge([
                'nama_dokumen' => 'Kajian Pendukung.pdf',
                'file' => UploadedFile::fake()->create(
                    'kajian.pdf',
                    200,
                    'application/pdf'
                ),
            ], $override)
        );
    }

    public function test_akademisi_peserta_dapat_mengunggah_kajian(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $this->jadikanPeserta($akademisi);

        $response = $this->unggah($akademisi);

        $response->assertCreated()
            ->assertJsonPath('data.jenis', DokumenEvent::JENIS_KAJIAN)
            ->assertJsonPath('data.nama', 'Kajian Pendukung.pdf')
            ->assertJsonPath('data.pengunggah', $akademisi->name);

        $dokumen = DokumenEvent::query()->firstOrFail();

        $this->assertSame($this->event->event_id, $dokumen->event_id);
        $this->assertSame($akademisi->id, $dokumen->pengunggah_akun_id);
        $this->assertSame(DokumenEvent::JENIS_KAJIAN, $dokumen->jenis);

        Storage::disk('local')->assertExists($dokumen->lokasi_file);
    }

    public function test_akademisi_yang_belum_diterima_tidak_dapat_upload(): void
    {
        $tanpaKeanggotaan = User::factory()->akademisi()->create();
        $menunggu = User::factory()->akademisi()->create();
        $ditolak = User::factory()->akademisi()->create();
        $anggotaEventLain = User::factory()->akademisi()->create();

        $this->jadikanPeserta($menunggu, null, KeanggotaanEvent::STATUS_MENUNGGU);
        $this->jadikanPeserta($ditolak, null, KeanggotaanEvent::STATUS_DITOLAK);
        $this->jadikanPeserta($anggotaEventLain, $this->buatEventLain());

        foreach ([$tanpaKeanggotaan, $menunggu, $ditolak, $anggotaEventLain] as $akademisi) {
            $this->unggah($akademisi)->assertForbidden();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_akademisi_tidak_dapat_upload_saat_event_tidak_dipublikasikan(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        foreach ([
            Event::STATUS_DRAFT,
            Event::STATUS_MENUNGGU_VERIFIKASI,
            Event::STATUS_DITUTUP,
            Event::STATUS_DIARSIPKAN,
        ] as $status) {
            $event = $this->buatEventLain($status);
            $this->jadikanPeserta($akademisi, $event);

            $this->unggah($akademisi, [], $event)->assertForbidden();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_non_akademisi_dan_tamu_tidak_dapat_upload(): void
    {
        $this->postJson(
            "/api/v1/akademisi/events/{$this->event->event_id}/dokumen-kajian",
            [
                'nama_dokumen' => 'Kajian Tamu.pdf',
                'file' => UploadedFile::fake()->create('kajian.pdf', 100, 'application/pdf'),
            ]
        )->assertUnauthorized();

        $penggunaLain = [
            $this->akunEo,
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->media()->create(),
            User::factory()->admin()->create(),
            User::factory()->pengunjung()->create(),
        ];

        foreach ($penggunaLain as $user) {
            $this->jadikanPeserta($user);
            $this->unggah($user)->assertForbidden();
        }

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_format_ukuran_dan_nama_dokumen_divalidasi(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $this->jadikanPeserta($akademisi);

        $this->unggah($akademisi, ['nama_dokumen' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_dokumen']);

        $this->unggah($akademisi, [
            'file' => UploadedFile::fake()->create(
                'kajian.exe',
                100,
                'application/octet-stream'
            ),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->unggah($akademisi, [
            'file' => UploadedFile::fake()->create(
                'kajian.pdf',
                5121,
                'application/pdf'
            ),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->assertDatabaseCount('dokumen_event', 0);
    }

    public function test_eo_pemilik_dapat_mengunduh_kajian_dan_ekstensi_dipertahankan(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $this->jadikanPeserta($akademisi);

        $response = $this->unggah($akademisi, [
            'nama_dokumen' => 'Kajian Wisata 2025/2026',
        ]);

        $id = $response->json('data.id');

        $this->actingAs($this->akunEo)
            ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$id}/download")
            ->assertDownload('Kajian Wisata 2025-2026.pdf');
    }

    public function test_stakeholder_diterima_dapat_mengunduh_termasuk_saat_event_ditutup_dan_diarsipkan(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $vendor = User::factory()->vendor()->create();

        $this->jadikanPeserta($akademisi);
        $this->jadikanPeserta($vendor);

        $response = $this->unggah($akademisi);
        $id = $response->json('data.id');

        foreach ([
            Event::STATUS_DIPUBLIKASIKAN,
            Event::STATUS_DITUTUP,
            Event::STATUS_DIARSIPKAN,
        ] as $status) {
            $this->event->update(['status_event' => $status]);

            $this->actingAs($vendor)
                ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$id}/download")
                ->assertDownload('Kajian Pendukung.pdf');
        }
    }

    public function test_pengguna_tidak_berwenang_ditolak_saat_download(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $vendorNonPeserta = User::factory()->vendor()->create();
        $vendorMenunggu = User::factory()->vendor()->create();
        $vendorDitolak = User::factory()->vendor()->create();
        $eoLain = User::factory()->eo()->create();
        $admin = User::factory()->admin()->create();
        Admin::create(['akun_id' => $admin->id, 'nama_admin' => 'Admin Uji']);
        $pengunjung = User::factory()->pengunjung()->create();

        $this->jadikanPeserta($akademisi);
        $this->jadikanPeserta($vendorMenunggu, null, KeanggotaanEvent::STATUS_MENUNGGU);
        $this->jadikanPeserta($vendorDitolak, null, KeanggotaanEvent::STATUS_DITOLAK);

        $response = $this->unggah($akademisi);
        $id = $response->json('data.id');
        $url = "/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$id}/download";

        $this->actingAs($admin)->getJson($url)->assertForbidden();
        $this->actingAs($pengunjung)->getJson($url)->assertForbidden();

        foreach ([$vendorNonPeserta, $vendorMenunggu, $vendorDitolak, $eoLain] as $user) {
            $this->actingAs($user)->get($url)->assertNotFound();
        }

        Auth::guard('web')->logout();
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_peserta_event_lain_dan_manipulasi_url_lintas_event_ditolak(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $vendorEventLain = User::factory()->vendor()->create();
        $eventLain = $this->buatEventLain();

        $this->jadikanPeserta($akademisi);
        $this->jadikanPeserta($vendorEventLain, $eventLain);

        $response = $this->unggah($akademisi);
        $id = $response->json('data.id');

        $this->actingAs($vendorEventLain)
            ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$id}/download")
            ->assertNotFound();

        $this->actingAs($vendorEventLain)
            ->get("/api/v1/events/{$eventLain->event_id}/dokumen-kajian/{$id}/download")
            ->assertNotFound();

        $this->actingAs($this->akunEo)
            ->get("/api/v1/events/{$eventLain->event_id}/dokumen-kajian/{$id}/download")
            ->assertNotFound();
    }

    public function test_dokumen_tidak_ditemukan_dan_file_hilang_mengembalikan_404(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $this->jadikanPeserta($akademisi);

        $this->actingAs($this->akunEo)
            ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/999999/download")
            ->assertNotFound();

        $response = $this->unggah($akademisi);
        $dokumen = DokumenEvent::query()->findOrFail($response->json('data.id'));

        Storage::disk('local')->delete($dokumen->lokasi_file);

        $this->actingAs($this->akunEo)
            ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$dokumen->dokumen_event_id}/download")
            ->assertNotFound();
    }

    public function test_dokumen_jenis_lain_tidak_dapat_diunduh_via_endpoint_kajian_dan_kajian_tidak_bocor(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $this->jadikanPeserta($akademisi);

        $kajianResponse = $this->unggah($akademisi);
        $kajianId = $kajianResponse->json('data.id');

        foreach ([
            DokumenEvent::JENIS_DOKUMEN,
            DokumenEvent::JENIS_LAYOUT,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            DokumenEvent::JENIS_SURAT_IZIN,
            DokumenEvent::JENIS_KESEPAKATAN,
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

            $this->actingAs($this->akunEo)
                ->get("/api/v1/events/{$this->event->event_id}/dokumen-kajian/{$dokumenLain->dokumen_event_id}/download")
                ->assertNotFound();
        }

        // Kajian tidak dapat diunduh melalui rute publik.
        $this->get(route('events.dokumen', [$this->event->event_id, $kajianId]))
            ->assertNotFound();

        // EO tidak dapat mengubah atau menghapus kajian melalui endpoint dokumen publik EO.
        $this->actingAs($this->akunEo)
            ->putJson("/api/v1/eo/events/{$this->event->event_id}/dokumen/{$kajianId}", [
                'nama_dokumen' => 'Diubah EO',
                'jenis' => DokumenEvent::JENIS_DOKUMEN,
            ])
            ->assertNotFound();

        $this->actingAs($this->akunEo)
            ->deleteJson("/api/v1/eo/events/{$this->event->event_id}/dokumen/{$kajianId}")
            ->assertNotFound();

        // Admin tidak dapat mengunduh kajian via rute unduhan pemeriksaan event publik.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.events.dokumen.unduh', [$this->event->event_id, $kajianId]))
            ->assertNotFound();
    }
}
