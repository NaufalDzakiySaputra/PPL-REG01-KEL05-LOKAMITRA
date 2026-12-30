<?php

namespace Tests\Feature\Media;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-15 / PBI-096: Media mencari informasi event dan materi publikasi.
class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private ?Eo $eo = null;

    private ?User $akunEo = null;

    private function eo(): Eo
    {
        if ($this->eo === null) {
            $this->akunEo = User::factory()->eo()->create();

            $this->eo = Eo::create([
                'akun_id' => $this->akunEo->id,
                'nama_eo_organisasi' => 'EO Pengujian PBI-096',
                'status_verifikasi' => Eo::STATUS_DISETUJUI,
            ]);
        }

        return $this->eo;
    }

    private function buatEvent(
        string $nama,
        string $status = Event::STATUS_DIPUBLIKASIKAN,
        int $selesaiDalamHari = 10
    ): Event {
        return Event::create([
            'eo_id' => $this->eo()->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays($selesaiDalamHari),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-096.',
            'status_event' => $status,
        ]);
    }

    private function hubungkanMedia(User $media, Event $event): void
    {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $media->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
        ]);
    }

    private function buatDokumen(
        Event $event,
        string $jenis,
        string $nama
    ): DokumenEvent {
        return DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $this->akunEo->id,
            'nama_dokumen' => $nama,
            'jenis' => $jenis,
            'lokasi_file' => 'dokumen-event/pengujian/'.$nama,
            'tanggal_upload' => now(),
        ]);
    }

    public function test_media_dapat_mencari_event_dan_materi_publikasi(): void
    {
        $media = User::factory()->media()->create();
        $event = $this->buatEvent('Festival Budaya Banyumas');

        $this->hubungkanMedia($media, $event);

        $materi = $this->buatDokumen(
            $event,
            DokumenEvent::JENIS_MATERI_PROMOSI,
            'Press Kit Festival.pdf'
        );

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'Festival']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('media/pencarian/Index')
                ->where('q', 'Festival')
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->where(
                    'hasil.events.0.href',
                    "/media/events/{$event->event_id}"
                )
                ->has('hasil.materi_publikasi', 1)
                ->where('hasil.materi_publikasi.0.id', $materi->dokumen_event_id)
                ->where(
                    'hasil.materi_publikasi.0.url',
                    route('api.v1.media.events.materi-promosi.download', [
                        $event->event_id,
                        $materi->dokumen_event_id,
                    ], false)
                ));

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'Press Kit']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 0)
                ->has('hasil.materi_publikasi', 1)
                ->where('hasil.materi_publikasi.0.nama', 'Press Kit Festival.pdf'));
    }

    public function test_media_hanya_melihat_materi_publikasi_yang_dapat_diakses(): void
    {
        $media = User::factory()->media()->create();

        $eventDiikuti = $this->buatEvent('Festival Materi Diikuti');
        $eventLain = $this->buatEvent('Festival Materi Lain');

        $this->hubungkanMedia($media, $eventDiikuti);

        $materiDiikuti = $this->buatDokumen(
            $eventDiikuti,
            DokumenEvent::JENIS_MATERI_PROMOSI,
            'Materi Publikasi Diikuti.pdf'
        );

        $this->buatDokumen(
            $eventLain,
            DokumenEvent::JENIS_MATERI_PROMOSI,
            'Materi Publikasi Lain.pdf'
        );

        $this->buatDokumen(
            $eventDiikuti,
            DokumenEvent::JENIS_LAYOUT,
            'Materi Layout Bukan Publikasi.pdf'
        );

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'Materi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 2)
                ->has('hasil.materi_publikasi', 1)
                ->where(
                    'hasil.materi_publikasi.0.id',
                    $materiDiikuti->dokumen_event_id
                )
                ->where(
                    'hasil.materi_publikasi.0.nama',
                    'Materi Publikasi Diikuti.pdf'
                ));
    }

    public function test_media_tidak_melihat_event_dan_materi_yang_tidak_dapat_diakses(): void
    {
        $media = User::factory()->media()->create();

        $eventDraft = $this->buatEvent(
            'Festival Rahasia',
            Event::STATUS_DRAFT
        );

        $this->hubungkanMedia($media, $eventDraft);

        $this->buatDokumen(
            $eventDraft,
            DokumenEvent::JENIS_MATERI_PROMOSI,
            'Press Kit Rahasia.pdf'
        );

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 0)
                ->has('hasil.materi_publikasi', 0));
    }

    public function test_media_diterima_tetap_melihat_event_dan_materi_saat_ditutup(): void
    {
        $media = User::factory()->media()->create();
        $event = $this->buatEvent(
            'Festival Ditutup',
            Event::STATUS_DITUTUP
        );

        $this->hubungkanMedia($media, $event);

        $materi = $this->buatDokumen(
            $event,
            DokumenEvent::JENIS_MATERI_PROMOSI,
            'Materi Penutupan.pdf'
        );

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'Ditutup']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->has('hasil.materi_publikasi', 1)
                ->where(
                    'hasil.materi_publikasi.0.id',
                    $materi->dokumen_event_id
                ));
    }

    public function test_pencarian_media_tanpa_kata_kunci_dan_tanpa_hasil_kosong(): void
    {
        $media = User::factory()->media()->create();

        $this->actingAs($media)
            ->get(route('media.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', '')
                ->has('hasil.events', 0)
                ->has('hasil.materi_publikasi', 0));

        $this->actingAs($media)
            ->get(route('media.pencarian.index', ['q' => 'KataTidakDitemukan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', 'KataTidakDitemukan')
                ->has('hasil.events', 0)
                ->has('hasil.materi_publikasi', 0));
    }

    public function test_hanya_media_yang_dapat_membuka_halaman_pencarian(): void
    {
        $this->get(route('media.pencarian.index'))
            ->assertRedirect('/login');

        foreach ([
            User::factory()->admin()->create(),
            User::factory()->eo()->create(),
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('media.pencarian.index'))
                ->assertForbidden();
        }
    }

    public function test_menu_pencarian_media_aktif(): void
    {
        $this->actingAs(User::factory()->media()->create())
            ->get(route('media.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Pencarian'
                        && $item['href'] === '/media/pencarian')));
    }
}
