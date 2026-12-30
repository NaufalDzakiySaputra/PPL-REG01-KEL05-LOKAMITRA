<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Models\DokumenEvent;
use App\Models\PermintaanKerjaSama;
use App\Models\PesanForum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class LogAktivitasApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_diskusi_dokumen_dan_kerja_sama_tercatat(): void
    {
        [$eo, , $event] = $this->buatEventForum();
        $vendor = User::factory()->vendor()->create();
        $this->actingAs($eo);

        $forum = $this->buatForum($event, $eo);

        PesanForum::create([
            'forum_id' => $forum->forum_id,
            'pengirim_akun_id' => $eo->id,
            'isi_pesan' => 'Panggung siap.',
            'waktu_kirim' => now(),
        ]);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $eo->id,
            'nama_dokumen' => 'Denah',
            'jenis' => DokumenEvent::JENIS_LAYOUT,
            'lokasi_file' => 'dokumen/denah.pdf',
            'tanggal_upload' => now(),
        ]);

        PermintaanKerjaSama::create([
            'event_id' => $event->event_id,
            'stakeholder_akun_id' => $vendor->id,
            'status' => PermintaanKerjaSama::STATUS_MENUNGGU,
        ]);

        foreach (['diskusi_topik_dibuat', 'diskusi_pesan_dikirim', 'dokumen_diunggah', 'kerja_sama_diajukan'] as $jenis) {
            $this->assertDatabaseHas('riwayat_aktivitas', [
                'akun_id' => $eo->id,
                'event_id' => $event->event_id,
                'jenis_aktivitas' => $jenis,
            ]);
        }
    }

    public function test_admin_melihat_log_lengkap(): void
    {
        [$eo, , $event] = $this->buatEventForum();
        $this->buatForum($event, $eo);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('api.v1.admin.log-aktivitas.index'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.jenis', 'diskusi_topik_dibuat')
            ->assertJsonPath('data.0.pelaku', $eo->name)
            ->assertJsonPath('data.0.event', $event->nama_event)
            ->assertJsonStructure(['data' => [['waktu']]]);
    }

    public function test_filter_jenis_event_dan_pencarian(): void
    {
        [$eo, , $event] = $this->buatEventForum();
        [$eoLain, $eventLain] = $this->buatEventDenganStatus('dipublikasikan', 'Pameran Batik');
        $this->buatForum($event, $eo, ['judul' => 'Tata panggung']);
        $this->buatForum($eventLain, $eoLain, ['judul' => 'Konsumsi']);

        $this->actingAs(User::factory()->admin()->create());

        $this->getJson(route('api.v1.admin.log-aktivitas.index', ['event_id' => $eventLain->event_id]))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.event', 'Pameran Batik');

        $this->getJson(route('api.v1.admin.log-aktivitas.index', ['q' => 'panggung']))
            ->assertJsonPath('total', 1);

        $this->getJson(route('api.v1.admin.log-aktivitas.index', ['jenis' => 'dokumen_diunggah']))
            ->assertJsonPath('total', 0);
    }

    public function test_admin_dapat_membuka_halaman(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.riwayat.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/riwayat/Index'));
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->actingAs(User::factory()->eo()->create());

        $this->getJson(route('api.v1.admin.log-aktivitas.index'))->assertForbidden();
        $this->get(route('admin.riwayat.index'))->assertForbidden();
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson(route('api.v1.admin.log-aktivitas.index'))->assertUnauthorized();
    }
}
