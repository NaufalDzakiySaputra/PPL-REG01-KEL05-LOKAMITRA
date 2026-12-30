<?php

namespace Tests\Feature\Api\V1\Eo;

use App\Models\PesanForum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class RiwayatDiskusiApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_pemilik_melihat_riwayat_secara_kronologis(): void
    {
        [$akun, , $event] = $this->buatEventForum();
        $forum = $this->buatForum($event, $akun, ['tanggal_dibuat' => now()->subHours(2)]);

        PesanForum::create([
            'forum_id' => $forum->forum_id,
            'pengirim_akun_id' => $akun->id,
            'isi_pesan' => 'Panggung siap dipasang.',
            'waktu_kirim' => now()->subHour(),
        ]);

        $this->actingAs($akun)
            ->getJson(route('api.v1.eo.events.riwayat-diskusi', $event->event_id))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.jenis', 'topik_dibuat')
            ->assertJsonPath('data.1.isi', 'Panggung siap dipasang.')
            ->assertJsonPath('data.1.pelaku.name', $akun->name);
    }

    public function test_riwayat_bisa_dicari(): void
    {
        [$akun, , $event] = $this->buatEventForum();
        $this->buatForum($event, $akun, ['judul' => 'Konsumsi panitia', 'deskripsi' => null]);
        $this->buatForum($event, $akun, ['judul' => 'Tata panggung', 'deskripsi' => null]);

        $this->actingAs($akun)
            ->getJson(route('api.v1.eo.events.riwayat-diskusi', [
                'event' => $event->event_id,
                'cari' => 'konsumsi',
            ]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.judul_topik', 'Konsumsi panitia');
    }

    public function test_eo_lain_ditolak(): void
    {
        [, , $event] = $this->buatEventForum();
        [$eoLain] = $this->buatEventDenganStatus('dipublikasikan');

        $this->actingAs($eoLain)
            ->getJson(route('api.v1.eo.events.riwayat-diskusi', $event->event_id))
            ->assertForbidden();
    }
}
