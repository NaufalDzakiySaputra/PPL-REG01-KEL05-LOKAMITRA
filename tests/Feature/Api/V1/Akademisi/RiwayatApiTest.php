<?php

namespace Tests\Feature\Api\V1\Akademisi;

use App\Models\DokumenEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class RiwayatApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_akademisi_melihat_dokumen_dan_pendampingan(): void
    {
        [, , $event] = $this->buatEventForum();
        $akademisi = User::factory()->akademisi()->create();
        $this->jadikanPeserta($akademisi, $event);
        $this->buatForum($event, $akademisi);

        $event->dokumen()->create([
            'pengunggah_akun_id' => $akademisi->id,
            'nama_dokumen' => 'Kajian dampak',
            'jenis' => DokumenEvent::JENIS_KAJIAN,
            'lokasi_file' => 'dokumen-event/kajian.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($akademisi)
            ->getJson(route('api.v1.akademisi.riwayat.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_event_yang_tidak_diikuti_ditolak(): void
    {
        [, , $event] = $this->buatEventForum();

        $this->actingAs(User::factory()->akademisi()->create())
            ->getJson(route('api.v1.akademisi.riwayat.index', ['event_id' => $event->event_id]))
            ->assertForbidden();
    }
}
