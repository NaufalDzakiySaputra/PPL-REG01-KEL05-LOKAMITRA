<?php

namespace Tests\Feature\Akademisi;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-11 / PBI-073: Akademisi melihat timeline, jadwal kegiatan, dan tenggat tugas
// yang diberikan untuk event yang diikutinya.
class TimelineAkademisiTest extends TestCase
{
    use RefreshDatabase;

    private Eo $eo;

    protected function setUp(): void
    {
        parent::setUp();

        $akunEo = User::factory()->eo()->create();
        $this->eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);
    }

    private function buatEvent(string $nama = 'Festival Budaya Banyumas', array $override = []): Event
    {
        return Event::create(array_merge([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
            'lokasi' => 'Alun-alun, Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ], $override));
    }

    private function ikuti(User $akun, Event $event, string $status = KeanggotaanEvent::STATUS_DITERIMA): void
    {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $akun->id,
            'status_keanggotaan' => $status,
        ]);
    }

    private function tugas(Event $event, User $penerima, string $judul, int $hari, string $status): Tugas
    {
        return Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $penerima->id,
            'judul' => $judul,
            'deskripsi' => 'Rincian '.$judul,
            'tanggal_deadline' => today()->addDays($hari)->setTime(17, 0),
            'status_tugas' => $status,
        ]);
    }

    public function test_akademisi_melihat_jadwal_kegiatan_dan_tenggat_tugas_yang_diberikan(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $event = $this->buatEvent();
        $this->ikuti($akademisi, $event);

        Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => 'Sesi pendampingan kajian',
            'waktu_mulai' => today()->addDays(5)->setTime(13, 0),
            'waktu_selesai' => today()->addDays(5)->setTime(15, 0),
        ]);
        $this->tugas($event, $akademisi, 'Dokumen kajian dampak', 9, 'berjalan');
        $this->tugas($event, $akademisi, 'Instrumen survei', 4, 'belum_mulai');
        $this->tugas($event, $akademisi, 'Draf laporan awal', 3, 'selesai');

        $this->actingAs($akademisi)
            ->get(route('akademisi.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('mitra/timeline/Index')
                ->where('path', '/akademisi/timeline')
                ->where('alamatEvent', '/akademisi/events')
                ->where('event.id', $event->event_id)
                ->where('ringkasan.agenda', 1)
                ->where('ringkasan.tenggat', 3)
                ->has('jadwal', 4)
                ->where('jadwal.0.jenis', 'rundown')
                ->where('jadwal.0.judul', 'Sesi pendampingan kajian')
                // Tenggat diurutkan dari yang paling dekat.
                ->where('jadwal.1.judul', 'Draf laporan awal')
                ->where('jadwal.1.status', 'selesai')
                ->where('jadwal.2.judul', 'Instrumen survei')
                ->where('jadwal.2.status', 'belum_mulai')
                ->where('jadwal.2.mulai', today()->addDays(4)->format('Y-m-d').'T17:00')
                ->where('jadwal.3.judul', 'Dokumen kajian dampak')
                ->where('jadwal.3.deskripsi', 'Rincian Dokumen kajian dampak')
            );
    }

    public function test_tugas_di_event_yang_tidak_diikuti_tidak_tampil(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $diikuti = $this->buatEvent('Event Diikuti');
        $tidakDiikuti = $this->buatEvent('Event Tidak Diikuti');
        $this->ikuti($akademisi, $diikuti);

        $this->tugas($diikuti, $akademisi, 'Tugas event diikuti', 3, 'berjalan');
        $this->tugas($tidakDiikuti, $akademisi, 'Tugas event lain', 4, 'berjalan');

        $this->actingAs($akademisi)
            ->get(route('akademisi.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 1)
                ->where('event.id', $diikuti->event_id)
                ->has('jadwal', 1)
                ->where('jadwal.0.judul', 'Tugas event diikuti')
            );

        $this->actingAs($akademisi)
            ->get(route('akademisi.timeline.index', ['event' => $tidakDiikuti->event_id]))
            ->assertNotFound();
    }

    public function test_jadwal_mengikuti_event_yang_dipilih(): void
    {
        $akademisi = User::factory()->akademisi()->create();
        $pertama = $this->buatEvent('Event Pertama');
        $kedua = $this->buatEvent('Event Kedua', [
            'tanggal_mulai' => today()->addDays(30)->toDateString(),
            'tanggal_selesai' => today()->addDays(31)->toDateString(),
        ]);
        $this->ikuti($akademisi, $pertama);
        $this->ikuti($akademisi, $kedua);

        $this->tugas($pertama, $akademisi, 'Tugas pertama', 3, 'berjalan');
        $this->tugas($kedua, $akademisi, 'Tugas kedua', 30, 'belum_mulai');

        $this->actingAs($akademisi)
            ->get(route('akademisi.timeline.index', ['event' => $kedua->event_id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.id', $kedua->event_id)
                ->has('jadwal', 1)
                ->where('jadwal.0.judul', 'Tugas kedua')
            );
    }

    public function test_akademisi_tanpa_keanggotaan_melihat_keadaan_kosong(): void
    {
        $this->buatEvent();

        $this->actingAs(User::factory()->akademisi()->create())
            ->get(route('akademisi.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event', null)
                ->has('jadwal', 0)
            );
    }

    public function test_hanya_akademisi_yang_dapat_membuka_halaman(): void
    {
        $this->get('/akademisi/timeline')->assertRedirect('/login');

        $this->actingAs(User::factory()->media()->create())
            ->get('/akademisi/timeline')
            ->assertForbidden();
    }

    public function test_menu_timeline_akademisi_aktif(): void
    {
        $this->actingAs(User::factory()->akademisi()->create())
            ->get(route('akademisi.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Timeline & Kalender' && $item['href'] === '/akademisi/timeline'))
            );
    }
}
