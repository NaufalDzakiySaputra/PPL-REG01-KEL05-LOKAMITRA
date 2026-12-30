<?php

namespace Tests\Feature\Api\V1\Media;

use App\Models\DokumenEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\V1\Forum\ForumTestHelpers;
use Tests\TestCase;

class RiwayatApiTest extends TestCase
{
    use ForumTestHelpers;
    use RefreshDatabase;

    public function test_media_melihat_materi_dan_unduhannya(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('materi/poster.pdf', 'isi');

        [$eo, , $event] = $this->buatEventForum();
        $media = User::factory()->media()->create();
        $this->jadikanPeserta($media, $event);

        $dokumen = $event->dokumen()->create([
            'pengunggah_akun_id' => $eo->id,
            'nama_dokumen' => 'Poster',
            'jenis' => DokumenEvent::JENIS_MATERI_PROMOSI,
            'lokasi_file' => 'materi/poster.pdf',
            'tanggal_upload' => now(),
        ]);

        $this->actingAs($media)
            ->get(route('api.v1.media.events.materi-promosi.download', [$event->event_id, $dokumen->dokumen_event_id]))
            ->assertOk();

        $this->actingAs($media)
            ->getJson(route('api.v1.media.riwayat.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_event_yang_tidak_diikuti_ditolak(): void
    {
        [, , $event] = $this->buatEventForum();

        $this->actingAs(User::factory()->media()->create())
            ->getJson(route('api.v1.media.riwayat.index', ['event_id' => $event->event_id]))
            ->assertForbidden();
    }
}
