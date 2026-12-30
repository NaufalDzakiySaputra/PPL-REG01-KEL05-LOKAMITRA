<?php

namespace Tests\Feature\Eo;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\PermintaanKerjaSama;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DokumenKesepakatanTest extends TestCase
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

    private function sepakatiKerjaSama(): void
    {
        PermintaanKerjaSama::create([
            'event_id' => $this->event->event_id,
            'stakeholder_akun_id' => $this->vendor->id,
            'pesan' => 'Kerja sama telah disepakati.',
            'status' => PermintaanKerjaSama::STATUS_DITERIMA,
        ]);

        KeanggotaanEvent::create([
            'event_id' => $this->event->event_id,
            'akun_id' => $this->vendor->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
            'tanggal_respons' => now(),
        ]);
    }

    private function buatDokumenKesepakatan(): DokumenEvent
    {
        Storage::fake('local');

        $this->sepakatiKerjaSama();

        $path = "dokumen-event/{$this->event->event_id}/kesepakatan/{$this->vendor->id}/kesepakatan.pdf";

        Storage::disk('local')->put(
            $path,
            '%PDF-1.4 isi pengujian'
        );

        return DokumenEvent::create([
            'event_id' => $this->event->event_id,
            'pengunggah_akun_id' => $this->vendor->id,
            'nama_dokumen' => 'Dokumen Kesepakatan.pdf',
            'jenis' => DokumenEvent::JENIS_KESEPAKATAN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);
    }

    public function test_eo_pemilik_dapat_melihat_dan_mengunduh_dokumen_kesepakatan(): void
    {
        $dokumen = $this->buatDokumenKesepakatan();

        // Dokumen muncul pada detail event milik EO.
        $this->actingAs($this->akunEo)
            ->get(route('eo.events.show', $this->event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->where(
                    'event.dokumen_kesepakatan.0.id',
                    $dokumen->dokumen_event_id
                )
                ->where(
                    'event.dokumen_kesepakatan.0.nama',
                    'Dokumen Kesepakatan.pdf'
                )
                ->where(
                    'event.dokumen_kesepakatan.0.vendor',
                    $this->vendor->name
                ));

        // EO pemilik dapat mengunduh dokumen.
        $this->actingAs($this->akunEo)
            ->get(route(
                'eo.events.dokumen-kesepakatan.download',
                [
                    $this->event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertOk()
            ->assertDownload('Dokumen Kesepakatan.pdf');
    }

    public function test_eo_lain_tidak_dapat_mengunduh_dokumen_kesepakatan(): void
    {
        $dokumen = $this->buatDokumenKesepakatan();

        $akunEoLain = User::factory()->eo()->create();

        Eo::create([
            'akun_id' => $akunEoLain->id,
            'nama_eo_organisasi' => 'EO Lain',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->actingAs($akunEoLain)
            ->get(route(
                'eo.events.dokumen-kesepakatan.download',
                [
                    $this->event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertForbidden();
    }

    public function test_dokumen_vendor_yang_belum_disepakati_tidak_ditampilkan(): void
    {
        Storage::fake('local');

        $path = "dokumen-event/{$this->event->event_id}/kesepakatan/{$this->vendor->id}/kesepakatan.pdf";

        Storage::disk('local')->put($path, '%PDF-1.4 isi uji');

        // Status kerja sama masih menunggu.
        PermintaanKerjaSama::create([
            'event_id' => $this->event->event_id,
            'stakeholder_akun_id' => $this->vendor->id,
            'pesan' => 'Menunggu persetujuan.',
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);

        DokumenEvent::create([
            'event_id' => $this->event->event_id,
            'pengunggah_akun_id' => $this->vendor->id,
            'nama_dokumen' => 'Dokumen Kesepakatan.pdf',
            'jenis' => DokumenEvent::JENIS_KESEPAKATAN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($this->akunEo)
            ->get(route('eo.events.show', $this->event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('event.dokumen_kesepakatan', 0));
    }

    public function test_dokumen_kesepakatan_tidak_dapat_diunduh_melalui_route_publik(): void
    {
        $dokumen = $this->buatDokumenKesepakatan();

        $this->get(route(
            'events.dokumen',
            [
                $this->event->event_id,
                $dokumen->dokumen_event_id,
            ]
        ))->assertNotFound();
    }
}
