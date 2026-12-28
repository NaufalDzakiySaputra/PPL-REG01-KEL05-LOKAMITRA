<?php

namespace Tests\Feature\Eo;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\GrupChat;
use App\Models\PesanChat;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PencarianTest extends TestCase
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

    private function buatEvent(Eo $eo, array $ubah = []): Event
    {
        return Event::create(array_merge([
            'eo_id' => $eo->eo_id,
            'nama_event' => 'Festival Nusantara',
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'lokasi' => 'Purwokerto',
            'deskripsi' => 'Deskripsi event.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ], $ubah));
    }

    public function test_eo_dapat_mencari_dokumen_tugas_dan_riwayat_pesan(): void
    {
        [$user, $eo] = $this->eoAktif();
        $event = $this->buatEvent($eo);

        DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $user->id,
            'nama_dokumen' => 'Poster Festival Nusantara',
            'jenis' => DokumenEvent::JENIS_MATERI_PROMOSI,
            'lokasi_file' => 'dokumen-event/poster.png',
            'tanggal_upload' => now(),
        ]);

        Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $user->id,
            'judul' => 'Persiapan Festival Nusantara',
            'deskripsi' => 'Persiapan acara.',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $grup = GrupChat::create([
            'event_id' => $event->event_id,
            'nama_grup' => 'Diskusi Festival',
            'tanggal_dibuat' => now(),
        ]);

        PesanChat::create([
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $user->id,
            'isi_pesan' => 'Pembahasan Festival Nusantara',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('eo.pencarian.index', ['q' => 'Festival Nusantara']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/pencarian/Index')
                ->where('q', 'Festival Nusantara')
                ->has('hasil.dokumen', 1)
                ->has('hasil.tugas', 1)
                ->has('hasil.pesan', 1));
    }

    public function test_eo_tidak_dapat_mencari_data_event_milik_eo_lain(): void
    {
        [$user, $eoSaya] = $this->eoAktif();
        [, $eoLain] = $this->eoAktif();

        $eventLain = $this->buatEvent($eoLain);

        DokumenEvent::create([
            'event_id' => $eventLain->event_id,
            'pengunggah_akun_id' => $user->id,
            'nama_dokumen' => 'Dokumen Rahasia',
            'jenis' => DokumenEvent::JENIS_MATERI_PROMOSI,
            'lokasi_file' => 'dokumen-event/rahasia.pdf',
            'tanggal_upload' => now(),
        ]);

        Tugas::create([
            'event_id' => $eventLain->event_id,
            'penerima_akun_id' => $user->id,
            'judul' => 'Tugas Rahasia',
            'tanggal_deadline' => now()->addDays(3),
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $grup = GrupChat::create([
            'event_id' => $eventLain->event_id,
            'nama_grup' => 'Grup Rahasia',
            'tanggal_dibuat' => now(),
        ]);

        PesanChat::create([
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $user->id,
            'isi_pesan' => 'Pesan Rahasia',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('eo.pencarian.index', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/pencarian/Index')
                ->has('hasil.dokumen', 0)
                ->has('hasil.tugas', 0)
                ->has('hasil.pesan', 0));
    }

    public function test_pencarian_tanpa_hasil_mengembalikan_daftar_kosong(): void
    {
        [$user] = $this->eoAktif();

        $this->actingAs($user)
            ->get(route('eo.pencarian.index', ['q' => 'KataTidakDitemukan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eo/pencarian/Index')
                ->where('q', 'KataTidakDitemukan')
                ->has('hasil.dokumen', 0)
                ->has('hasil.tugas', 0)
                ->has('hasil.pesan', 0));
    }

    public function test_hanya_eo_yang_dapat_membuka_halaman_pencarian(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->actingAs($vendor)
            ->get(route('eo.pencarian.index'))
            ->assertForbidden();
    }
}
