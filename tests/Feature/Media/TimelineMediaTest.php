<?php

namespace Tests\Feature\Media;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-11 / PBI-074: Media melihat jadwal dan rundown pelaksanaan event yang diikutinya
// untuk menyiapkan peliputan.
class TimelineMediaTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private User $akunEo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->akunEo = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $this->akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->event = Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Alun-alun, Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function mediaAnggota(string $status = KeanggotaanEvent::STATUS_DITERIMA): User
    {
        $media = User::factory()->media()->create();

        KeanggotaanEvent::create([
            'event_id' => $this->event->event_id,
            'akun_id' => $media->id,
            'status_keanggotaan' => $status,
        ]);

        return $media;
    }

    private function agenda(string $judul, int $hari, int $jam, ?int $jamSelesai = null): Timeline
    {
        return Timeline::create([
            'event_id' => $this->event->event_id,
            'judul_aktivitas' => $judul,
            'deskripsi' => 'Rincian '.$judul,
            'waktu_mulai' => today()->addDays($hari)->setTime($jam, 0),
            'waktu_selesai' => $jamSelesai ? today()->addDays($hari)->setTime($jamSelesai, 0) : null,
        ]);
    }

    public function test_media_melihat_jadwal_dan_rundown_pelaksanaan_event(): void
    {
        $media = $this->mediaAnggota();
        $this->agenda('Konferensi pers', 3, 14, 15);
        $this->agenda('Pembukaan', 2, 8, 9);

        $this->actingAs($media)
            ->get(route('media.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('mitra/timeline/Index')
                ->where('path', '/media/timeline')
                ->where('alamatEvent', '/media/events')
                ->where('event.id', $this->event->event_id)
                ->where('event.lokasi', 'Alun-alun, Banyumas')
                ->where('ringkasan.agenda', 2)
                ->where('ringkasan.tenggat', 0)
                // Urut menurut waktu mulai, bukan urutan pembuatan.
                ->where('jadwal.0.judul', 'Pembukaan')
                ->where('jadwal.0.mulai', today()->addDays(2)->format('Y-m-d').'T08:00')
                ->where('jadwal.0.selesai', today()->addDays(2)->format('Y-m-d').'T09:00')
                ->where('jadwal.1.judul', 'Konferensi pers')
                ->where('jadwal.1.deskripsi', 'Rincian Konferensi pers')
            );
    }

    public function test_jadwal_terbaru_tampil_setelah_eo_menyimpan_perubahan(): void
    {
        $media = $this->mediaAnggota();
        $agenda = $this->agenda('Pembukaan', 2, 8, 9);

        $this->travel(5)->seconds();

        $this->actingAs($this->akunEo)
            ->putJson("/api/v1/eo/events/{$this->event->event_id}/rundown/{$agenda->timeline_id}", [
                'judul_aktivitas' => 'Pembukaan',
                'deskripsi' => 'Rincian Pembukaan',
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertOk();

        $this->actingAs($media)
            ->get(route('media.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('jadwal.0.mulai', today()->addDays(3)->format('Y-m-d').'T10:00')
                ->where('jadwal.0.selesai', today()->addDays(3)->format('Y-m-d').'T11:00')
                ->where('jadwal.0.diperbarui', now()->format('Y-m-d\TH:i'))
            );
    }

    public function test_agenda_yang_dihapus_eo_tidak_lagi_tampil(): void
    {
        $media = $this->mediaAnggota();
        $agenda = $this->agenda('Pembukaan', 2, 8);
        $this->agenda('Penutupan', 4, 16);

        $this->actingAs($this->akunEo)
            ->deleteJson("/api/v1/eo/events/{$this->event->event_id}/rundown/{$agenda->timeline_id}")
            ->assertOk();

        $this->actingAs($media)
            ->get(route('media.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('jadwal', 1)
                ->where('jadwal.0.judul', 'Penutupan')
            );
    }

    public function test_media_yang_belum_diterima_atau_ditolak_tidak_melihat_jadwal(): void
    {
        $this->agenda('Pembukaan', 2, 8);

        foreach ([KeanggotaanEvent::STATUS_MENUNGGU, KeanggotaanEvent::STATUS_DITOLAK] as $status) {
            $media = $this->mediaAnggota($status);

            $this->actingAs($media)
                ->get(route('media.timeline.index'))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('event', null)
                    ->has('jadwal', 0)
                );
        }
    }

    public function test_media_tidak_melihat_jadwal_event_yang_belum_dipublikasikan(): void
    {
        $media = $this->mediaAnggota();
        $this->agenda('Pembukaan', 2, 8);

        $this->event->update(['status_event' => Event::STATUS_DRAFT]);

        $this->actingAs($media)
            ->get(route('media.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page->where('event', null));

        $this->actingAs($media)
            ->get(route('media.timeline.index', ['event' => $this->event->event_id]))
            ->assertNotFound();
    }

    public function test_hanya_media_yang_dapat_membuka_halaman(): void
    {
        $this->get('/media/timeline')->assertRedirect('/login');

        $this->actingAs(User::factory()->akademisi()->create())
            ->get('/media/timeline')
            ->assertForbidden();
    }

    public function test_menu_timeline_media_aktif(): void
    {
        $this->actingAs(User::factory()->media()->create())
            ->get(route('media.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Timeline & Kalender' && $item['href'] === '/media/timeline'))
            );
    }
}
