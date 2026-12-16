<?php

namespace Tests\Feature\Eo;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// PBI-036: halaman detail EO menjadi tempat memperbarui informasi publik event
// (rundown, layout/dokumen, regulasi, dan kontak darurat).
class EventShowTest extends TestCase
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

    private function buatEvent(Eo $eo, array $ubah = []): Event
    {
        return Event::create(array_merge([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ], $ubah));
    }

    public function test_pemilik_melihat_halaman_detail_event_yang_bisa_diubah(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($user)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->where('event.id', $event->event_id)
                ->where('event.nama', 'Festival Budaya')
                ->where('event.dapat_diubah', true));
    }

    public function test_event_ditutup_tetap_bisa_dilihat_tetapi_tidak_dapat_diubah(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo, ['status_event' => Event::STATUS_DITUTUP]);

        $this->actingAs($user)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->where('event.dapat_diubah', false));
    }

    public function test_eo_lain_tidak_bisa_membuka_detail_event(): void
    {
        [, $eo] = $this->eoAktif();
        [$userLain] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($userLain)
            ->get(route('eo.events.show', $event))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        [, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->get(route('eo.events.show', $event))
            ->assertRedirect(route('login'));
    }

    public function test_halaman_detail_eo_hanya_memuat_kajian_dari_akademisi_diterima(): void
    {
        [$userEo, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $akademisiDiterima = User::factory()->akademisi()->create();
        $akademisiMenunggu = User::factory()->akademisi()->create();

        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $akademisiDiterima->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
            'tanggal_respons' => now(),
        ]);

        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $akademisiMenunggu->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_MENUNGGU,
            'tanggal_bergabung' => now(),
        ]);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $akademisiDiterima->id,
            'nama_dokumen' => 'Kajian Akademisi Diterima',
            'jenis' => DokumenEvent::JENIS_KAJIAN,
            'lokasi_file' => 'dokumen-event/kajian-diterima.pdf',
            'tanggal_upload' => now(),
        ]);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $akademisiMenunggu->id,
            'nama_dokumen' => 'Kajian Akademisi Menunggu',
            'jenis' => DokumenEvent::JENIS_KAJIAN,
            'lokasi_file' => 'dokumen-event/kajian-menunggu.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($userEo)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->has('event.kajian_akademisi', 1)
                ->where('event.kajian_akademisi.0.nama', 'Kajian Akademisi Diterima')
                ->where('event.kajian_akademisi.0.pengunggah', $akademisiDiterima->name));
    }

    public function test_halaman_detail_eo_menampilkan_materi_promosi_yang_diunggah(): void
    {
        [$userEo, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $materi = DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $userEo->id,
            'nama_dokumen' => 'Poster Publikasi.png',
            'jenis' => DokumenEvent::JENIS_MATERI_PROMOSI,
            'lokasi_file' => 'dokumen-event/poster.png',
            'tanggal_upload' => now(),
        ]);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $userEo->id,
            'nama_dokumen' => 'Denah Event.pdf',
            'jenis' => DokumenEvent::JENIS_LAYOUT,
            'lokasi_file' => 'dokumen-event/denah.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($userEo)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/events/Show')
                ->has('event.materi_promosi', 1)
                ->where('event.materi_promosi.0.id', $materi->dokumen_event_id)
                ->where('event.materi_promosi.0.nama', 'Poster Publikasi.png')
                ->where('event.materi_promosi.0.jenis', DokumenEvent::JENIS_MATERI_PROMOSI));
    }
}
