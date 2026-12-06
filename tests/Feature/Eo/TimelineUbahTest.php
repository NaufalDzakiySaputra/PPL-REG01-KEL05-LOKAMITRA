<?php

namespace Tests\Feature\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Notifikasi;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// PBI-070: EO memperbarui jadwal kegiatan dan stakeholder terkait diberi tahu.
class TimelineUbahTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Eo $eo;

    private Event $event;

    private Timeline $agenda;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->eo()->create();
        $this->eo = Eo::create([
            'akun_id' => $this->user->id,
            'nama_eo_organisasi' => 'EO Banyumas Creative',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);
        $this->event = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Alun-alun, Banyumas',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
        $this->agenda = Timeline::create([
            'event_id' => $this->event->event_id,
            'judul_aktivitas' => 'Pembukaan',
            'deskripsi' => 'Sambutan panitia.',
            'waktu_mulai' => today()->addDays(2)->setTime(8, 0),
            'waktu_selesai' => today()->addDays(2)->setTime(9, 0),
        ]);
    }

    private function anggota(string $status): User
    {
        $akun = User::factory()->vendor()->create();

        KeanggotaanEvent::create([
            'event_id' => $this->event->event_id,
            'akun_id' => $akun->id,
            'status_keanggotaan' => $status,
        ]);

        return $akun;
    }

    private function alamat(?Timeline $agenda = null): string
    {
        $agenda ??= $this->agenda;

        return "/api/v1/eo/events/{$this->event->event_id}/rundown/{$agenda->timeline_id}";
    }

    private function isian(array $override = []): array
    {
        return array_merge([
            'judul_aktivitas' => 'Pembukaan',
            'deskripsi' => 'Sambutan panitia.',
            'waktu_mulai' => today()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'waktu_selesai' => today()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i'),
        ], $override);
    }

    public function test_perubahan_jadwal_valid_tersimpan(): void
    {
        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian([
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(3)->setTime(11, 30)->format('Y-m-d\TH:i'),
            ]))
            ->assertOk();

        $this->agenda->refresh();

        $this->assertSame(today()->addDays(3)->setTime(10, 0)->toDateTimeString(), $this->agenda->waktu_mulai->toDateTimeString());
        $this->assertSame(today()->addDays(3)->setTime(11, 30)->toDateTimeString(), $this->agenda->waktu_selesai->toDateTimeString());
    }

    public function test_timeline_langsung_menampilkan_jadwal_terbaru_dan_penanda_diperbarui(): void
    {
        $this->travel(5)->seconds();

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian([
                'judul_aktivitas' => 'Pembukaan Resmi',
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => null,
            ]))
            ->assertOk();

        $this->actingAs($this->user)
            ->get(route('eo.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rundown', 1)
                ->where('rundown.0.judul', 'Pembukaan Resmi')
                ->where('rundown.0.mulai', today()->addDays(3)->format('Y-m-d').'T10:00')
                ->where('rundown.0.selesai', null)
                ->where('rundown.0.diperbarui', now()->format('Y-m-d\TH:i'))
            );
    }

    public function test_agenda_yang_belum_pernah_diubah_tidak_memiliki_penanda(): void
    {
        $this->actingAs($this->user)
            ->get(route('eo.timeline.index'))
            ->assertInertia(fn (Assert $page) => $page->where('rundown.0.diperbarui', null));
    }

    public function test_anggota_diterima_mendapat_notifikasi_perubahan_waktu(): void
    {
        $diterima = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);
        $menunggu = $this->anggota(KeanggotaanEvent::STATUS_MENUNGGU);
        $ditolak = $this->anggota(KeanggotaanEvent::STATUS_DITOLAK);
        $bukanAnggota = User::factory()->media()->create();

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian([
                'waktu_mulai' => today()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => today()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'),
            ]))
            ->assertOk();

        $this->assertSame(1, Notifikasi::where('akun_id', $diterima->id)->count());
        $this->assertSame(0, Notifikasi::where('akun_id', $menunggu->id)->count());
        $this->assertSame(0, Notifikasi::where('akun_id', $ditolak->id)->count());
        $this->assertSame(0, Notifikasi::where('akun_id', $bukanAnggota->id)->count());
        $this->assertSame(0, Notifikasi::where('akun_id', $this->user->id)->count());

        $notifikasi = Notifikasi::where('akun_id', $diterima->id)->first();

        $this->assertSame('belum_dibaca', $notifikasi->status_baca);
        $this->assertStringContainsString('Festival Budaya Banyumas', $notifikasi->isi_notifikasi);
        $this->assertStringContainsString('Pembukaan', $notifikasi->isi_notifikasi);
        // Waktu lama (08:00 - 09:00) dan waktu baru (10:00 - 11:00) sama-sama tercantum.
        $this->assertStringContainsString('08:00 - 09:00', $notifikasi->isi_notifikasi);
        $this->assertStringContainsString('10:00 - 11:00', $notifikasi->isi_notifikasi);
    }

    public function test_perubahan_judul_juga_diberitahukan(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian(['judul_aktivitas' => 'Pembukaan Resmi']))
            ->assertOk();

        $isi = Notifikasi::where('akun_id', $anggota->id)->value('isi_notifikasi');

        $this->assertStringContainsString('Pembukaan Resmi', $isi);
        $this->assertStringContainsString('judul berubah', $isi);
    }

    public function test_perubahan_deskripsi_saja_tidak_mengirim_notifikasi(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian(['deskripsi' => 'Deskripsi baru.']))
            ->assertOk();

        $this->assertSame(0, Notifikasi::where('akun_id', $anggota->id)->count());
    }

    public function test_menyimpan_tanpa_perubahan_tidak_mengirim_notifikasi(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian())
            ->assertOk();

        $this->assertSame(0, Notifikasi::where('akun_id', $anggota->id)->count());
    }

    public function test_perubahan_tidak_valid_ditolak_tanpa_notifikasi(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian([
                'waktu_mulai' => today()->addDays(30)->setTime(8, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => null,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['waktu_mulai']);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian(['judul_aktivitas' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['judul_aktivitas']);

        $this->assertSame(0, Notifikasi::where('akun_id', $anggota->id)->count());
        $this->assertSame('Pembukaan', $this->agenda->fresh()->judul_aktivitas);
    }

    public function test_eo_lain_tidak_dapat_mengubah_dan_tidak_ada_notifikasi(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);
        $eoLain = User::factory()->eo()->create();
        Eo::create([
            'akun_id' => $eoLain->id,
            'nama_eo_organisasi' => 'EO Lain',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $this->actingAs($eoLain)
            ->putJson($this->alamat(), $this->isian(['judul_aktivitas' => 'Diretas']))
            ->assertForbidden();

        $this->assertSame('Pembukaan', $this->agenda->fresh()->judul_aktivitas);
        $this->assertSame(0, Notifikasi::where('akun_id', $anggota->id)->count());
    }

    public function test_event_ditutup_tidak_dapat_diubah_jadwalnya(): void
    {
        $this->event->update(['status_event' => Event::STATUS_DITUTUP]);

        $this->actingAs($this->user)
            ->putJson($this->alamat(), $this->isian(['judul_aktivitas' => 'Diubah']))
            ->assertForbidden();

        $this->assertSame('Pembukaan', $this->agenda->fresh()->judul_aktivitas);
    }

    public function test_menghapus_agenda_menghapusnya_dan_memberi_tahu_anggota(): void
    {
        $anggota = $this->anggota(KeanggotaanEvent::STATUS_DITERIMA);

        $this->actingAs($this->user)
            ->deleteJson($this->alamat())
            ->assertOk();

        $this->assertDatabaseMissing('timeline', ['timeline_id' => $this->agenda->timeline_id]);

        $isi = Notifikasi::where('akun_id', $anggota->id)->value('isi_notifikasi');

        $this->assertStringContainsString('dibatalkan', $isi);
        $this->assertStringContainsString('Pembukaan', $isi);
    }

    public function test_agenda_event_lain_tidak_dapat_diubah_lewat_event_sendiri(): void
    {
        $eventLain = Event::create([
            'eo_id' => $this->eo->eo_id,
            'nama_event' => 'Event Lain',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->addDays(2)->toDateString(),
            'tanggal_selesai' => today()->addDays(4)->toDateString(),
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Deskripsi.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
        $agendaLain = Timeline::create([
            'event_id' => $eventLain->event_id,
            'judul_aktivitas' => 'Agenda Event Lain',
            'waktu_mulai' => today()->addDays(2)->setTime(8, 0),
        ]);

        $this->actingAs($this->user)
            ->putJson($this->alamat($agendaLain), $this->isian(['judul_aktivitas' => 'Diubah']))
            ->assertNotFound();

        $this->assertSame('Agenda Event Lain', $agendaLain->fresh()->judul_aktivitas);
    }
}
