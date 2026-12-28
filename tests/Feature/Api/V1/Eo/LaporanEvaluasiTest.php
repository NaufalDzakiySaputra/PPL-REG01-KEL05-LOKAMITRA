<?php

namespace Tests\Feature\Api\V1\Eo;

use App\Models\Eo;
use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// F-13 / PBI-078: EO menyusun laporan evaluasi untuk event yang sudah ditutup.
class LaporanEvaluasiTest extends TestCase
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

    private function buatEvent(Eo $eo, string $status = Event::STATUS_DITUTUP): Event
    {
        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Budaya Banyumas',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today()->subDays(10),
            'tanggal_selesai' => today()->subDays(5),
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Event pengujian PBI-078.',
            'status_event' => $status,
            'tanggal_ditutup' => $status === Event::STATUS_DITUTUP ? now() : null,
        ]);
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'ringkasan' => 'Festival berjalan lancar dengan 2.000 pengunjung.',
            'evaluasi' => 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.',
            'kendala' => 'Cuaca hujan pada hari kedua.',
            'rekomendasi' => 'Siapkan tenda cadangan untuk tahun depan.',
        ], $ubah);
    }

    public function test_eo_dapat_menyimpan_laporan_evaluasi_event_ditutup(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertCreated()
            ->assertJsonPath('message', 'Laporan evaluasi berhasil disimpan.')
            ->assertJsonPath('data.event_id', $event->event_id)
            ->assertJsonPath('data.eo_id', $eo->eo_id)
            ->assertJsonPath('data.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.');

        $this->assertDatabaseHas('laporan_evaluasi', [
            'event_id' => $event->event_id,
            'eo_id' => $eo->eo_id,
            'ringkasan' => 'Festival berjalan lancar dengan 2.000 pengunjung.',
            'evaluasi' => 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.',
            'kendala' => 'Cuaca hujan pada hari kedua.',
            'rekomendasi' => 'Siapkan tenda cadangan untuk tahun depan.',
        ]);

        $laporan = LaporanEvaluasi::query()->firstOrFail();
        $this->assertNotNull($laporan->tanggal_disimpan);
    }

    public function test_eo_dapat_memperbarui_laporan_evaluasi_yang_sudah_ada(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertCreated();

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid([
                'ringkasan' => 'Ringkasan diperbarui.',
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Laporan evaluasi berhasil disimpan.')
            ->assertJsonPath('data.ringkasan', 'Ringkasan diperbarui.');

        $this->assertDatabaseCount('laporan_evaluasi', 1);
        $this->assertDatabaseHas('laporan_evaluasi', [
            'event_id' => $event->event_id,
            'ringkasan' => 'Ringkasan diperbarui.',
        ]);
    }

    public function test_laporan_ditolak_untuk_event_yang_belum_ditutup(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo, Event::STATUS_DIPUBLIKASIKAN);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Laporan evaluasi hanya dapat disusun untuk event yang sudah ditutup.');

        $this->assertDatabaseCount('laporan_evaluasi', 0);
    }

    public function test_laporan_ditolak_untuk_event_draft_dan_diarsipkan(): void
    {
        [$akun, $eo] = $this->eoAktif();

        foreach ([Event::STATUS_DRAFT, Event::STATUS_DIARSIPKAN] as $status) {
            $event = $this->buatEvent($eo, $status);

            $this->actingAs($akun)
                ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
                ->assertUnprocessable();
        }

        $this->assertDatabaseCount('laporan_evaluasi', 0);
    }

    public function test_eo_lain_tidak_dapat_menyimpan_laporan_evaluasi(): void
    {
        [, $eo] = $this->eoAktif();
        [$akunLain] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akunLain)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda bukan pemilik event ini.');

        $this->assertDatabaseCount('laporan_evaluasi', 0);
    }

    public function test_validasi_kolom_wajib_dan_format(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ringkasan', 'evaluasi'])
            ->assertJsonPath('errors.ringkasan.0', 'Ringkasan laporan wajib diisi.')
            ->assertJsonPath('errors.evaluasi.0', 'Isi evaluasi wajib diisi.');

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid([
                'ringkasan' => str_repeat('a', 256),
                'evaluasi' => 'pendek',
                'kendala' => ['bukan teks'],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ringkasan', 'evaluasi', 'kendala']);

        $this->assertDatabaseCount('laporan_evaluasi', 0);
    }

    public function test_eo_dapat_membaca_laporan_evaluasi_yang_tersimpan(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akun)
            ->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertCreated();

        $this->actingAs($akun)
            ->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertOk()
            ->assertJsonPath('data.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.')
            ->assertJsonPath('data.evaluasi', 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.');
    }

    public function test_halaman_detail_event_menampilkan_laporan_evaluasi(): void
    {
        [$akun, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->actingAs($akun)
            ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertCreated();

        $this->actingAs($akun)
            ->get(route('eo.events.show', $event))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('eo/events/Show')
                ->where('event.laporan_evaluasi.ringkasan', 'Festival berjalan lancar dengan 2.000 pengunjung.')
                ->where('event.laporan_evaluasi.evaluasi', 'Target peserta terlampaui dan rangkaian acara berjalan tepat waktu.'));
    }

    public function test_tamu_tidak_dapat_mengakses_laporan_evaluasi(): void
    {
        [, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        $this->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
            ->assertUnauthorized();

        $this->getJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi")
            ->assertUnauthorized();
    }

    public function test_role_selain_eo_tidak_dapat_menyimpan_laporan_evaluasi(): void
    {
        [, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        foreach ([
            User::factory()->vendor()->create(),
            User::factory()->pemda()->create(),
            User::factory()->admin()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->postJson("/api/v1/eo/events/{$event->event_id}/laporan-evaluasi", $this->dataValid())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('laporan_evaluasi', 0);
    }

    public function test_event_tidak_ada_menghasilkan_404(): void
    {
        [$akun] = $this->eoAktif();

        $this->actingAs($akun)
            ->postJson('/api/v1/eo/events/999999/laporan-evaluasi', $this->dataValid())
            ->assertNotFound();
    }
}
