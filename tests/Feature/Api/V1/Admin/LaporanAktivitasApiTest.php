<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Models\Admin;
use App\Models\Eo;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// F-13 / PBI-080: API laporan aktivitas keseluruhan untuk Pengelola Platform.
class LaporanAktivitasApiTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        $user = User::factory()->admin()->create();
        Admin::create(['akun_id' => $user->id]);

        return $user;
    }

    private function buatEoEvent(array $ubahEvent = []): array
    {
        $userEo = User::factory()->eo()->create();
        $eo = Eo::create([
            'akun_id' => $userEo->id,
            'nama_eo_organisasi' => 'EO Banyumas',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        $event = Event::create(array_merge([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->subDays(10),
            'tanggal_selesai' => today()->subDays(5),
            'lokasi' => 'Purwokerto',
            'status_event' => Event::STATUS_DITUTUP,
            'tanggal_ditutup' => now(),
        ], $ubahEvent));

        return [$userEo, $eo, $event];
    }

    private function catatAktivitas(User $akun, ?Event $event, string $jenis, string $deskripsi, ?string $waktu = null): RiwayatAktivitas
    {
        return RiwayatAktivitas::create([
            'akun_id' => $akun->id,
            'event_id' => $event?->event_id,
            'jenis_aktivitas' => $jenis,
            'deskripsi' => $deskripsi,
            'waktu_aktivitas' => $waktu ?? now(),
        ]);
    }

    public function test_admin_mendapat_agregasi_seluruh_event_dan_laporan_evaluasi(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, $eo, $eventDitutup] = $this->buatEoEvent();
        [, , $eventDipublikasikan] = $this->buatEoEvent([
            'nama_event' => 'Festival Balon',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
            'tanggal_ditutup' => null,
        ]);
        [, , $eventDraft] = $this->buatEoEvent([
            'nama_event' => 'Workshop Kriya',
            'status_event' => Event::STATUS_DRAFT,
            'tanggal_ditutup' => null,
        ]);

        LaporanEvaluasi::create([
            'event_id' => $eventDitutup->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Festival berjalan lancar.',
            'evaluasi' => 'Target peserta terlampaui.',
            'tanggal_disimpan' => now(),
        ]);

        $this->catatAktivitas($eoUser, $eventDitutup, 'membuat_event', 'Membuat event Festival Budaya Banyumas.');
        $this->catatAktivitas($eoUser, $eventDipublikasikan, 'dokumen_diunggah', 'Mengunggah dokumen denah.');

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index'))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_event', 3)
            ->assertJsonPath('ringkasan.total_laporan_evaluasi', 1)
            ->assertJsonPath('ringkasan.event_dengan_laporan', 1)
            ->assertJsonPath('ringkasan.event_tanpa_laporan', 2)
            ->assertJsonPath('ringkasan.total_aktivitas', 2)
            // 3 akun EO: pemilik tiap event ditambah akun admin tidak dihitung.
            ->assertJsonPath('ringkasan.total_eo', 3)
            ->assertJsonPath('laporan_evaluasi.total', 1)
            ->assertJsonPath('laporan_evaluasi.data.0.event', 'Festival Budaya Banyumas')
            ->assertJsonPath('laporan_evaluasi.data.0.eo', 'EO Banyumas')
            ->assertJsonPath('laporan_evaluasi.data.0.ringkasan', 'Festival berjalan lancar.')
            ->assertJsonPath('aktivitas.total', 2)
            ->assertJsonPath('filter.urutan', 'waktu')
            ->assertJsonPath('filter.arah', 'desc');
    }

    public function test_per_status_event_dan_per_jenis_aktivitas_sesuai_database(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, , $eventDitutup] = $this->buatEoEvent();
        $this->buatEoEvent([
            'nama_event' => 'Festival Balon',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
            'tanggal_ditutup' => null,
        ]);

        $this->catatAktivitas($eoUser, $eventDitutup, 'membuat_event', 'Membuat event.');
        $this->catatAktivitas($eoUser, $eventDitutup, 'bergabung_event', 'Bergabung event.');
        $this->catatAktivitas($eoUser, $eventDitutup, 'membuat_event', 'Membuat event lagi.');

        $respon = $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index'))
            ->assertOk();

        $status = collect($respon->json('per_status_event'))->pluck('jumlah', 'status');
        // Di test ini hanya ada satu event ditutup dan satu event dipublikasikan.
        $this->assertSame(1, (int) $status[Event::STATUS_DITUTUP]);
        $this->assertSame(1, (int) $status[Event::STATUS_DIPUBLIKASIKAN]);
        $this->assertSame(0, (int) $status[Event::STATUS_DRAFT]);

        $jenis = collect($respon->json('per_jenis_aktivitas'))->pluck('jumlah', 'jenis');
        $this->assertSame(2, (int) $jenis['membuat_event']);
        $this->assertSame(1, (int) $jenis['bergabung_event']);
    }

    public function test_filter_rentang_waktu_jenis_event_dan_status(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, $eo, $eventA] = $this->buatEoEvent([
            'nama_event' => 'Festival Budaya Banyumas',
            'tanggal_mulai' => today()->subDays(20),
        ]);
        [, , $eventB] = $this->buatEoEvent([
            'nama_event' => 'Pameran UMKM',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
            'tanggal_ditutup' => null,
            'tanggal_mulai' => today()->subDays(2),
        ]);

        LaporanEvaluasi::create([
            'event_id' => $eventA->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Laporan lama.',
            'evaluasi' => 'Isi evaluasi laporan lama.',
            'tanggal_disimpan' => now()->subDays(15),
        ]);
        LaporanEvaluasi::create([
            'event_id' => $eventB->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Laporan baru.',
            'evaluasi' => 'Isi evaluasi laporan baru.',
            'tanggal_disimpan' => now(),
        ]);

        $this->catatAktivitas($eoUser, $eventA, 'membuat_event', 'Aktivitas lama.', now()->subDays(15)->toDateTimeString());
        $this->catatAktivitas($eoUser, $eventB, 'dokumen_diunggah', 'Aktivitas baru.', now()->toDateTimeString());

        $dari = now()->subDays(3)->toDateString();
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['dari' => $dari]))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_aktivitas', 1)
            ->assertJsonPath('aktivitas.data.0.deskripsi', 'Aktivitas baru.')
            ->assertJsonPath('laporan_evaluasi.total', 1)
            ->assertJsonPath('laporan_evaluasi.data.0.ringkasan', 'Laporan baru.');

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'sampai' => now()->subDays(10)->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_aktivitas', 1)
            ->assertJsonPath('aktivitas.data.0.deskripsi', 'Aktivitas lama.')
            ->assertJsonPath('laporan_evaluasi.total', 1)
            ->assertJsonPath('laporan_evaluasi.data.0.ringkasan', 'Laporan lama.');

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['jenis' => 'dokumen_diunggah']))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_aktivitas', 1)
            ->assertJsonPath('aktivitas.data.0.deskripsi', 'Aktivitas baru.')
            ->assertJsonPath('laporan_evaluasi.total', 0);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['event_id' => $eventB->event_id]))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_event', 1)
            ->assertJsonPath('ringkasan.total_aktivitas', 1)
            ->assertJsonPath('laporan_evaluasi.total', 1)
            ->assertJsonPath('laporan_evaluasi.data.0.event', 'Pameran UMKM');

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['status_event' => Event::STATUS_DIPUBLIKASIKAN]))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_event', 1)
            ->assertJsonPath('laporan_evaluasi.data.0.event', 'Pameran UMKM');
    }

    public function test_filter_jenis_laporan_evaluasi(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, $eo, $event] = $this->buatEoEvent();

        LaporanEvaluasi::create([
            'event_id' => $event->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Ringkasan.',
            'evaluasi' => 'Evaluasi yang valid.',
            'tanggal_disimpan' => now(),
        ]);
        $this->catatAktivitas($eoUser, $event, 'membuat_event', 'Membuat event.');

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['jenis' => 'laporan_evaluasi']))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_aktivitas', 0)
            ->assertJsonPath('laporan_evaluasi.total', 1)
            ->assertJsonPath('per_jenis_aktivitas.0.jenis', 'laporan_evaluasi')
            ->assertJsonPath('per_jenis_aktivitas.0.jumlah', 1);
    }

    public function test_pengurutan_aktivitas(): void
    {
        $admin = $this->buatAdmin();
        [$eoUser, , $eventA] = $this->buatEoEvent(['nama_event' => 'Zebra Festival']);
        [, , $eventB] = $this->buatEoEvent([
            'nama_event' => 'Alpha Expo',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
            'tanggal_ditutup' => null,
        ]);

        $pelakuA = User::factory()->eo()->create(['name' => 'Andi']);
        $pelakuB = User::factory()->eo()->create(['name' => 'Budi']);

        $lama = $this->catatAktivitas($pelakuB, $eventA, 'dokumen_diunggah', 'Aktivitas lama.', now()->subDays(5)->toDateTimeString());
        $baru = $this->catatAktivitas($pelakuA, $eventB, 'membuat_event', 'Aktivitas baru.', now()->toDateTimeString());

        // Urut waktu menaik: yang lama dulu.
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['urutan' => 'waktu', 'arah' => 'asc']))
            ->assertOk()
            ->assertJsonPath('aktivitas.data.0.id', $lama->riwayat_id)
            ->assertJsonPath('aktivitas.data.1.id', $baru->riwayat_id);

        // Urut waktu menurun: yang baru dulu.
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['urutan' => 'waktu', 'arah' => 'desc']))
            ->assertOk()
            ->assertJsonPath('aktivitas.data.0.id', $baru->riwayat_id)
            ->assertJsonPath('aktivitas.data.1.id', $lama->riwayat_id);

        // Urut nama event menaik: Alpha Expo dulu.
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['urutan' => 'event', 'arah' => 'asc']))
            ->assertOk()
            ->assertJsonPath('aktivitas.data.0.event', 'Alpha Expo')
            ->assertJsonPath('aktivitas.data.1.event', 'Zebra Festival');

        // Urut nama pelaku menaik: Andi dulu.
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['urutan' => 'pelaku', 'arah' => 'asc']))
            ->assertOk()
            ->assertJsonPath('aktivitas.data.0.pelaku', 'Andi')
            ->assertJsonPath('aktivitas.data.1.pelaku', 'Budi');

        // Urut jenis aktivitas menaik: dokumen_diunggah dulu.
        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', ['urutan' => 'jenis', 'arah' => 'asc']))
            ->assertOk()
            ->assertJsonPath('aktivitas.data.0.jenis', 'dokumen_diunggah')
            ->assertJsonPath('aktivitas.data.1.jenis', 'membuat_event');
    }

    public function test_validasi_parameter_filter(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'dari' => now()->toDateString(),
                'sampai' => now()->subDays(5)->toDateString(),
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.')
            ->assertJsonValidationErrors(['sampai']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'status_event' => 'tidak_dikenal',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status_event']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'urutan' => 'kolom_aneh',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'arah' => 'naik',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['arah']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'event_id' => 999999,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['event_id']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.admin.laporan-aktivitas.index', [
                'jenis' => str_repeat('a', 101),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis']);
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->buatEoEvent();

        foreach ([
            User::factory()->eo()->create(),
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->komunitas()->create(),
            User::factory()->akademisi()->create(),
            User::factory()->media()->create(),
            User::factory()->pengunjung()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->getJson(route('api.v1.admin.laporan-aktivitas.index'))
                ->assertForbidden();
        }
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson(route('api.v1.admin.laporan-aktivitas.index'))
            ->assertUnauthorized();
    }
}
