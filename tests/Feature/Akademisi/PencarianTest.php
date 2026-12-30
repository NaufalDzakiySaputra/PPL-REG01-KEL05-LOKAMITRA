<?php

namespace Tests\Feature\Akademisi;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-15 / PBI-095: Akademisi mencari dokumen dan informasi kegiatan.
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(
        string $nama,
        string $status = Event::STATUS_DIPUBLIKASIKAN,
        int $selesaiDalamHari = 10
    ): Event {
        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Pengujian PBI-095',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays($selesaiDalamHari),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-095.',
            'status_event' => $status,
        ]);
    }

    private function hubungkanAkademisi(User $akademisi, Event $event): void
    {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $akademisi->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
        ]);
    }

    private function buatDokumen(
        Event $event,
        User $pengunggah,
        string $jenis,
        string $nama
    ): DokumenEvent {
        return DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $pengunggah->id,
            'nama_dokumen' => $nama,
            'jenis' => $jenis,
            'lokasi_file' => 'dokumen-event/pengujian/'.$nama,
            'tanggal_upload' => now(),
        ]);
    }

    public function test_akademisi_dapat_mencari_kajian_dan_informasi_kegiatan(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $event = $this->buatEvent('Festival Budaya Banyumas');

        $this->hubungkanAkademisi($akademisi, $event);

        $kajian = $this->buatDokumen(
            $event,
            $akademisi,
            DokumenEvent::JENIS_KAJIAN,
            'Kajian Dampak Ekonomi Festival.pdf'
        );

        $dokumenPublik = $this->buatDokumen(
            $event,
            $akademisi,
            DokumenEvent::JENIS_LAYOUT,
            'Denah Festival.pdf'
        );

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Dampak Ekonomi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('akademisi/pencarian/Index')
                ->where('q', 'Dampak Ekonomi')
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.id', $kajian->dokumen_event_id)
                ->where(
                    'hasil.dokumen.0.url',
                    route('api.v1.events.dokumen-kajian.download', [
                        $event->event_id,
                        $kajian->dokumen_event_id,
                    ], false)
                )
                ->has('hasil.kegiatan', 0));

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Festival']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.kegiatan', 1)
                ->where('hasil.kegiatan.0.id', $event->event_id)
                ->where('hasil.kegiatan.0.nama', 'Festival Budaya Banyumas')
                ->where(
                    'hasil.kegiatan.0.href',
                    "/akademisi/events/{$event->event_id}"
                )
                ->has('hasil.dokumen', 2));

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Denah']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.id', $dokumenPublik->dokumen_event_id)
                ->where(
                    'hasil.dokumen.0.url',
                    route('events.dokumen', [
                        $event->event_id,
                        $dokumenPublik->dokumen_event_id,
                    ], false)
                ));
    }

    public function test_akademisi_tidak_melihat_kajian_event_yang_tidak_diterima(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $akademisiPeserta = User::factory()->akademisi()->create();
        $event = $this->buatEvent('Festival Publik Banyumas');

        $this->hubungkanAkademisi($akademisiPeserta, $event);

        $this->buatDokumen(
            $event,
            $akademisiPeserta,
            DokumenEvent::JENIS_KAJIAN,
            'Kajian Publik Banyumas.pdf'
        );

        $this->buatDokumen(
            $event,
            $akademisiPeserta,
            DokumenEvent::JENIS_DOKUMEN,
            'Dokumen Publik Banyumas.pdf'
        );

        // Event publik tetap bisa dicari, tetapi kajian hanya untuk anggota diterima.
        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Publik Banyumas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.kegiatan', 1)
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.nama', 'Dokumen Publik Banyumas.pdf'));
    }

    public function test_akademisi_tidak_melihat_event_dan_dokumen_yang_tidak_dapat_diakses(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $akademisiPeserta = User::factory()->akademisi()->create();

        $eventDraft = $this->buatEvent(
            'Festival Rahasia',
            Event::STATUS_DRAFT
        );

        $this->hubungkanAkademisi($akademisiPeserta, $eventDraft);

        $this->buatDokumen(
            $eventDraft,
            $akademisiPeserta,
            DokumenEvent::JENIS_KAJIAN,
            'Kajian Rahasia.pdf'
        );

        $this->buatDokumen(
            $eventDraft,
            $akademisiPeserta,
            DokumenEvent::JENIS_LAYOUT,
            'Denah Rahasia.pdf'
        );

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.dokumen', 0)
                ->has('hasil.kegiatan', 0));
    }

    public function test_akademisi_diterima_tetap_melihat_kajian_event_ditutup(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $event = $this->buatEvent(
            'Festival Ditutup',
            Event::STATUS_DITUTUP
        );

        $this->hubungkanAkademisi($akademisi, $event);

        $kajian = $this->buatDokumen(
            $event,
            $akademisi,
            DokumenEvent::JENIS_KAJIAN,
            'Kajian Penutupan.pdf'
        );

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'Ditutup']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.id', $kajian->dokumen_event_id)
                ->has('hasil.kegiatan', 1)
                ->where('hasil.kegiatan.0.id', $event->event_id));
    }

    public function test_pencarian_akademisi_tanpa_kata_kunci_dan_tanpa_hasil_kosong(): void
    {
        $akademisi = User::factory()->akademisi()->create();

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', '')
                ->has('hasil.dokumen', 0)
                ->has('hasil.kegiatan', 0));

        $this->actingAs($akademisi)
            ->get(route('akademisi.pencarian.index', ['q' => 'KataTidakDitemukan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', 'KataTidakDitemukan')
                ->has('hasil.dokumen', 0)
                ->has('hasil.kegiatan', 0));
    }

    public function test_hanya_akademisi_yang_dapat_membuka_halaman_pencarian(): void
    {
        $this->get(route('akademisi.pencarian.index'))
            ->assertRedirect('/login');

        foreach ([
            User::factory()->admin()->create(),
            User::factory()->eo()->create(),
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->media()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('akademisi.pencarian.index'))
                ->assertForbidden();
        }
    }

    public function test_menu_pencarian_akademisi_aktif(): void
    {
        $this->actingAs(User::factory()->akademisi()->create())
            ->get(route('akademisi.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Pencarian'
                        && $item['href'] === '/akademisi/pencarian')));
    }
}
