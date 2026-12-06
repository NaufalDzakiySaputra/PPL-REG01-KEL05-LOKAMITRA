<?php

namespace Tests\Feature\Komunitas;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Timeline;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// F-11 / PBI-069: Komunitas Lokal melihat jadwal dan tenggat event yang diikutinya.
class TimelineKomunitasTest extends TestCase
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

    private function buatEvent(array $override = []): Event
    {
        return Event::create(array_merge([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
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

    private function agenda(Event $event, string $judul, int $hari, int $jam): Timeline
    {
        return Timeline::create([
            'event_id' => $event->event_id,
            'judul_aktivitas' => $judul,
            'waktu_mulai' => today()->addDays($hari)->setTime($jam, 0),
        ]);
    }

    private function tugas(Event $event, User $penerima, string $judul, int $hari, string $status = 'berjalan'): Tugas
    {
        return Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $penerima->id,
            'judul' => $judul,
            'tanggal_deadline' => today()->addDays($hari)->setTime(16, 30),
            'status_tugas' => $status,
        ]);
    }

    public function test_komunitas_melihat_rundown_dan_tenggat_event_yang_diikuti(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $event = $this->buatEvent();
        $this->ikuti($komunitas, $event);

        $this->agenda($event, 'Pembukaan', 2, 8);
        $this->agenda($event, 'Penutupan', 4, 15);
        $this->tugas($event, $komunitas, 'Briefing komunitas lokal', 1);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('mitra/timeline/Index')
                ->where('event.id', $event->event_id)
                ->where('path', '/komunitas/timeline')
                ->where('ringkasan.agenda', 2)
                ->where('ringkasan.tenggat', 1)
                ->has('jadwal', 3)
                ->where('jadwal.0.jenis', 'rundown')
                ->where('jadwal.0.judul', 'Pembukaan')
                ->where('jadwal.0.mulai', today()->addDays(2)->format('Y-m-d').'T08:00')
                ->where('jadwal.2.jenis', 'tenggat')
                ->where('jadwal.2.judul', 'Briefing komunitas lokal')
                ->where('jadwal.2.mulai', today()->addDay()->format('Y-m-d').'T16:30')
                ->where('jadwal.2.status', 'berjalan')
            );
    }

    public function test_tenggat_hanya_milik_akun_yang_login(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $vendor = User::factory()->vendor()->create();
        $event = $this->buatEvent();
        $this->ikuti($komunitas, $event);
        $this->ikuti($vendor, $event);

        $this->tugas($event, $komunitas, 'Tugas komunitas', 1);
        $this->tugas($event, $vendor, 'Tugas vendor', 2);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('ringkasan.tenggat', 1)
                ->where('jadwal.0.judul', 'Tugas komunitas')
            );
    }

    public function test_hanya_event_yang_diikuti_dan_dipublikasikan_yang_tampil(): void
    {
        $komunitas = User::factory()->komunitas()->create();

        $diikuti = $this->buatEvent(['nama_event' => 'Event Diikuti']);
        $this->ikuti($komunitas, $diikuti);

        $menunggu = $this->buatEvent(['nama_event' => 'Event Menunggu']);
        $this->ikuti($komunitas, $menunggu, KeanggotaanEvent::STATUS_MENUNGGU);

        $ditolak = $this->buatEvent(['nama_event' => 'Event Ditolak']);
        $this->ikuti($komunitas, $ditolak, KeanggotaanEvent::STATUS_DITOLAK);

        $this->buatEvent(['nama_event' => 'Bukan Anggota']);

        $draft = $this->buatEvent(['nama_event' => 'Event Draft', 'status_event' => Event::STATUS_DRAFT]);
        $this->ikuti($komunitas, $draft);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 1)
                ->where('events.0.nama', 'Event Diikuti')
            );
    }

    public function test_event_yang_tidak_diikuti_tidak_dapat_dipilih(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $diikuti = $this->buatEvent();
        $this->ikuti($komunitas, $diikuti);
        $lain = $this->buatEvent(['nama_event' => 'Bukan Anggota']);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index', ['event' => $lain->event_id]))
            ->assertNotFound();

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index', ['event' => $diikuti->event_id]))
            ->assertOk();
    }

    public function test_komunitas_dapat_memilih_antar_event_yang_diikuti(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $pertama = $this->buatEvent(['nama_event' => 'Event Pertama']);
        $kedua = $this->buatEvent([
            'nama_event' => 'Event Kedua',
            'tanggal_mulai' => today()->addDays(20)->toDateString(),
            'tanggal_selesai' => today()->addDays(21)->toDateString(),
        ]);
        $this->ikuti($komunitas, $pertama);
        $this->ikuti($komunitas, $kedua);

        Timeline::create([
            'event_id' => $kedua->event_id,
            'judul_aktivitas' => 'Agenda Event Kedua',
            'waktu_mulai' => today()->addDays(20)->setTime(9, 0),
        ]);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.id', $pertama->event_id)
                ->has('events', 2)
            );

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index', ['event' => $kedua->event_id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.id', $kedua->event_id)
                ->where('jadwal.0.judul', 'Agenda Event Kedua')
            );
    }

    public function test_komunitas_tanpa_keanggotaan_melihat_keadaan_kosong(): void
    {
        $this->buatEvent();

        $this->actingAs(User::factory()->komunitas()->create())
            ->get(route('komunitas.timeline.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event', null)
                ->has('events', 0)
                ->has('jadwal', 0)
                ->where('alamatEvent', '/komunitas/events')
            );
    }

    public function test_perubahan_jadwal_dari_eo_langsung_tampil(): void
    {
        $komunitas = User::factory()->komunitas()->create();
        $event = $this->buatEvent();
        $this->ikuti($komunitas, $event);
        $agenda = $this->agenda($event, 'Pembukaan', 2, 8);

        $agenda->update(['waktu_mulai' => today()->addDays(3)->setTime(10, 0)]);

        $this->actingAs($komunitas)
            ->get(route('komunitas.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('jadwal.0.mulai', today()->addDays(3)->format('Y-m-d').'T10:00')
            );
    }

    public function test_hanya_komunitas_yang_dapat_membuka_halaman(): void
    {
        $this->get('/komunitas/timeline')->assertRedirect('/login');

        $this->actingAs(User::factory()->vendor()->create())
            ->get('/komunitas/timeline')
            ->assertForbidden();

        $this->actingAs(User::factory()->pemda()->create())
            ->get('/komunitas/timeline')
            ->assertForbidden();
    }

    public function test_menu_timeline_komunitas_aktif(): void
    {
        $this->actingAs(User::factory()->komunitas()->create())
            ->get(route('komunitas.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('menu.items', fn ($items) => collect($items)
                    ->contains(fn ($item) => $item['label'] === 'Timeline & Kalender' && $item['href'] === '/komunitas/timeline'))
            );
    }
}
