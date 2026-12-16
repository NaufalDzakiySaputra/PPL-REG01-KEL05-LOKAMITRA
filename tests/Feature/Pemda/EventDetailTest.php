<?php

namespace Tests\Feature\Pemda;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KontakDaruratEvent;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-06 Informasi Event Publik (PBI-038): Pemerintah Daerah dapat melihat
// detail event dan regulasi, tetapi hanya untuk event yang sudah dipublikasikan.
class EventDetailTest extends TestCase
{
    use RefreshDatabase;

    private ?Eo $eo = null;

    private ?User $akunEo = null;

    private function pemda(): User
    {
        return User::factory()->pemda()->create();
    }

    private function eo(): Eo
    {
        if ($this->eo === null) {
            $this->akunEo = User::factory()->eo()->create();
            $this->eo = Eo::create([
                'akun_id' => $this->akunEo->id,
                'nama_eo_organisasi' => 'EO Uji',
                'status_verifikasi' => 'disetujui',
            ]);
        }

        return $this->eo;
    }

    private function buatEvent(string $status, int $selesaiDalamHari = 30): Event
    {
        return Event::create([
            'eo_id' => $this->eo()->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'deskripsi' => 'Deskripsi event uji.',
            'lokasi' => 'Alun-alun, Banyumas',
            'kategori_event' => 'Festival Budaya',
            'informasi_regulasi' => 'Dilarang membawa benda tajam.',
            'tanggal_mulai' => today()->subDay(),
            'tanggal_selesai' => today()->addDays($selesaiDalamHari),
            'status_event' => $status,
        ]);
    }

    public function test_pemda_melihat_daftar_event_terpublikasi(): void
    {
        $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('pemda/events/Index')
                ->has('events.data', 1)
                ->where('events.data.0.nama', 'Festival Budaya Banyumas')
                ->where('events.data.0.kategori', 'Festival Budaya')
                ->has('filter')
                ->has('pilihan.kategori')
                ->has('pilihan.kota'));
    }

    public function test_daftar_hanya_memuat_event_dipublikasikan_dan_belum_berakhir(): void
    {
        $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        $this->buatEvent(Event::STATUS_DRAFT);
        $this->buatEvent(Event::STATUS_MENUNGGU_VERIFIKASI);
        $this->buatEvent(Event::STATUS_DITUTUP);
        $this->buatEvent(Event::STATUS_DIARSIPKAN);
        $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN, -3);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.nama', 'Festival Budaya Banyumas'));
    }

    public function test_kartu_daftar_mengarah_ke_detail_area_pemda(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'events.data.0.href',
                    "/pemda/events/{$event->event_id}",
                ));
    }

    public function test_pemda_melihat_detail_event_dan_regulasi(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.show', $event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('pemda/events/Show')
                ->where('event.id', $event->event_id)
                ->where('event.nama', 'Festival Budaya Banyumas')
                ->where('event.deskripsi', 'Deskripsi event uji.')
                ->where('event.lokasi', 'Alun-alun, Banyumas')
                ->where('event.kategori', 'Festival Budaya')
                ->where(
                    'event.informasi_regulasi',
                    'Dilarang membawa benda tajam.',
                )
                ->has('event.tanggal_mulai')
                ->has('event.tanggal_selesai')
                ->has('event.daftar_sampai'));
    }

    public function test_detail_menampilkan_event_yang_dipilih_bukan_event_lain(): void
    {
        $lain = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        $lain->update([
            'nama_event' => 'Pasar Rakyat Solo',
            'lokasi' => 'Solo, Jawa Tengah',
            'informasi_regulasi' => 'Wajib memakai alas kaki tertutup.',
        ]);

        $dipilih = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        $dipilih->update([
            'nama_event' => 'Karnaval Banyumas',
            'lokasi' => 'Purwokerto, Banyumas',
            'informasi_regulasi' => 'Dilarang memarkir kendaraan di bahu jalan.',
        ]);

        // AC: informasi yang ditampilkan sesuai dengan event yang dipilih.
        $this->actingAs($this->pemda())
            ->get(route('pemda.events.show', $dipilih->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.id', $dipilih->event_id)
                ->where('event.nama', 'Karnaval Banyumas')
                ->where('event.lokasi', 'Purwokerto, Banyumas')
                ->where(
                    'event.informasi_regulasi',
                    'Dilarang memarkir kendaraan di bahu jalan.',
                ));
    }

    public function test_setiap_kartu_daftar_menaut_ke_event_yang_sesuai(): void
    {
        $pertama = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        $pertama->update([
            'nama_event' => 'Event Pertama',
            'tanggal_mulai' => today()->addDays(2),
        ]);

        $kedua = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        $kedua->update([
            'nama_event' => 'Event Kedua',
            'tanggal_mulai' => today()->addDays(5),
        ]);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 2)
                ->where('events.data.0.nama', 'Event Pertama')
                ->where(
                    'events.data.0.href',
                    "/pemda/events/{$pertama->event_id}",
                )
                ->where('events.data.1.nama', 'Event Kedua')
                ->where(
                    'events.data.1.href',
                    "/pemda/events/{$kedua->event_id}",
                ));
    }

    public function test_dokumen_event_dapat_diunduh_pemda_dari_halaman_detail(): void
    {
        Storage::fake('local');

        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);
        Storage::disk('local')->put('dokumen-event/denah-pemda.pdf', 'isi pdf uji');

        $dokumen = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $this->akunEo->id,
            'nama_dokumen' => 'Denah Venue.pdf',
            'lokasi_file' => 'dokumen-event/denah-pemda.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.show', $event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'event.dokumen.0.unduh_url',
                    route('events.dokumen', [
                        $event->event_id,
                        $dokumen->dokumen_event_id,
                    ], false),
                ));

        $this->actingAs($this->pemda())
            ->get(route('events.dokumen', [
                $event->event_id,
                $dokumen->dokumen_event_id,
            ]))
            ->assertOk();
    }

    public function test_detail_memuat_rundown_urut_waktu_dan_dokumen(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        // Dibuat tidak urut untuk memastikan service mengurutkannya.
        Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Penutupan',
            'waktu_mulai' => today()->setTime(15, 0),
            'waktu_selesai' => today()->setTime(17, 0),
        ]);
        Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Pembukaan',
            'waktu_mulai' => today()->setTime(8, 0),
            'waktu_selesai' => today()->setTime(9, 0),
        ]);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $this->akunEo->id,
            'nama_dokumen' => 'Denah Lokasi.pdf',
            'lokasi_file' => 'dokumen-event/denah-lokasi.pdf',
            'tanggal_upload' => now(),
        ]);

        KontakDaruratEvent::create([
            'event_id' => $event->event_id,
            'nama' => 'Pos Medis',
            'nomor_telepon' => '081200000001',
        ]);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.show', $event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('event.rundown', 2)
                ->where('event.rundown.0.judul', 'Pembukaan')
                ->where('event.rundown.1.judul', 'Penutupan')
                ->has('event.dokumen', 1)
                ->where('event.dokumen.0.nama', 'Denah Lokasi.pdf')
                ->has('event.kontak_darurat', 1)
                ->where('event.kontak_darurat.0.nama', 'Pos Medis'));
    }

    public function test_detail_event_non_publik_mengembalikan_404(): void
    {
        foreach ([
            Event::STATUS_DRAFT,
            Event::STATUS_MENUNGGU_VERIFIKASI,
            Event::STATUS_DITUTUP,
            Event::STATUS_DIARSIPKAN,
        ] as $status) {
            $event = $this->buatEvent($status);

            $this->actingAs($this->pemda())
                ->get(route('pemda.events.show', $event->event_id))
                ->assertNotFound();

            $event->delete();
        }
    }

    public function test_detail_event_yang_sudah_berakhir_mengembalikan_404(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN, -1);

        $this->actingAs($this->pemda())
            ->get(route('pemda.events.show', $event->event_id))
            ->assertNotFound();
    }

    public function test_peran_selain_pemda_tidak_boleh_mengakses_halaman(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $peran = [
            User::factory()->eo()->create(),
            User::factory()->admin()->create(),
            User::factory()->vendor()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->media()->create(),
            User::factory()->pengunjung()->create(),
        ];

        foreach ($peran as $user) {
            $this->actingAs($user)
                ->get(route('pemda.events.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('pemda.events.show', $event->event_id))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $this->get(route('pemda.events.index'))
            ->assertRedirect(route('login'));

        $this->get(route('pemda.events.show', $event->event_id))
            ->assertRedirect(route('login'));
    }

    public function test_menu_pemda_memuat_tautan_informasi_event(): void
    {
        $this->actingAs($this->pemda())
            ->get(route('pemda.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items.1.label', 'Event')
                ->where('menu.items.1.href', '/pemda/events'));
    }

    public function test_pemda_dapat_melihat_dan_mengunduh_permohonan_izin(): void
    {
        Storage::fake('local');

        $event = $this->buatEvent(Event::STATUS_DIPUBLIKASIKAN);

        $path = "dokumen-event/{$event->event_id}/permohonan-izin/permohonan.pdf";

        Storage::disk('local')->put(
            $path,
            '%PDF-1.4 isi pengujian'
        );

        $dokumen = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $this->akunEo->id,
            'nama_dokumen' => 'Surat Permohonan Izin.pdf',
            'jenis' => DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'lokasi_file' => $path,
            'tanggal_upload' => now(),
        ]);

        $pemda = $this->pemda();

        // Pemda dapat melihat dokumen pada detail event.
        $this->actingAs($pemda)
            ->get(route('pemda.events.show', $event->event_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'event.permohonan_izin.0.id',
                    $dokumen->dokumen_event_id
                )
                ->where(
                    'event.permohonan_izin.0.nama',
                    'Surat Permohonan Izin.pdf'
                ));

        // Pemda dapat mengunduh dokumen.
        $this->actingAs($pemda)
            ->get(route(
                'pemda.events.dokumen-permohonan-izin',
                [
                    $event->event_id,
                    $dokumen->dokumen_event_id,
                ]
            ))
            ->assertOk()
            ->assertDownload('Surat Permohonan Izin.pdf');
    }
}
