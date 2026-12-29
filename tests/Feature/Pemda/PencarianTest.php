<?php

namespace Tests\Feature\Pemda;

use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PencarianTest extends TestCase
{
    use RefreshDatabase;

    private function buatEvent(string $nama = 'Festival Budaya Banyumas'): Event
    {
        $akunEo = User::factory()->eo()->create();

        $eo = Eo::create([
            'akun_id' => $akunEo->id,
            'nama_eo_organisasi' => 'EO Pengujian PBI-092',
            'status_verifikasi' => Eo::STATUS_DISETUJUI,
        ]);

        return Event::create([
            'eo_id' => $eo->eo_id,
            'nama_event' => $nama,
            'kategori_event' => 'Festival Budaya',
            'tanggal_mulai' => today(),
            'tanggal_selesai' => today()->addDays(10),
            'lokasi' => 'Alun-alun Banyumas',
            'deskripsi' => 'Event pengujian PBI-092.',
            'status_event' => Event::STATUS_DIPUBLIKASIKAN,
        ]);
    }

    private function hubungkanPemda(User $pemda, Event $event): void
    {
        KeanggotaanEvent::create([
            'event_id' => $event->event_id,
            'akun_id' => $pemda->id,
            'status_keanggotaan' => KeanggotaanEvent::STATUS_DITERIMA,
            'tanggal_bergabung' => now(),
        ]);
    }

    private function buatDokumen(
        Event $event,
        User $pemda,
        string $jenis,
        string $nama
    ): DokumenEvent {
        return DokumenEvent::create([
            'event_id' => $event->event_id,
            'pengunggah_akun_id' => $pemda->id,
            'nama_dokumen' => $nama,
            'jenis' => $jenis,
            'lokasi_file' => 'dokumen-event/pengujian/'.$nama,
            'tanggal_upload' => now(),
        ]);
    }

    public function test_pemda_dapat_mencari_dokumen_perizinan_berdasarkan_nama(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $this->hubungkanPemda($pemda, $event);

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Permohonan Izin Festival.pdf'
        );

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_SURAT_IZIN,
            'Surat Izin Festival.pdf'
        );

        $this->actingAs($pemda)
            ->get(route('pemda.pencarian.index', ['q' => 'Permohonan Izin']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('pemda/pencarian/Index')
                ->where('q', 'Permohonan Izin')
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.nama', 'Permohonan Izin Festival.pdf'));
    }

    public function test_pemda_dapat_mencari_informasi_event_berdasarkan_lokasi(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $this->hubungkanPemda($pemda, $event);

        $this->actingAs($pemda)
            ->get(route('pemda.pencarian.index', ['q' => 'Banyumas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $event->event_id)
                ->where('hasil.events.0.nama', 'Festival Budaya Banyumas'));
    }

    public function test_pencarian_hanya_menampilkan_event_dalam_kewenangan_pemda(): void
    {
        $pemda = User::factory()->pemda()->create();

        $eventMilikPemda = $this->buatEvent('Festival Banyumas');
        $eventLain = $this->buatEvent('Festival Purwokerto');

        $this->hubungkanPemda($pemda, $eventMilikPemda);

        $this->buatDokumen(
            $eventMilikPemda,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Izin Banyumas.pdf'
        );

        $this->buatDokumen(
            $eventLain,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Izin Purwokerto.pdf'
        );

        $this->actingAs($pemda)
            ->get(route('pemda.pencarian.index', ['q' => 'Festival']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.events', 1)
                ->where('hasil.events.0.id', $eventMilikPemda->event_id)
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.nama', 'Izin Banyumas.pdf'));
    }

    public function test_pencarian_hanya_menampilkan_dokumen_perizinan(): void
    {
        $pemda = User::factory()->pemda()->create();
        $event = $this->buatEvent();

        $this->hubungkanPemda($pemda, $event);

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_PERMOHONAN_IZIN,
            'Dokumen Izin.pdf'
        );

        $this->buatDokumen(
            $event,
            $pemda,
            DokumenEvent::JENIS_DOKUMEN,
            'Dokumen Umum.pdf'
        );

        $this->actingAs($pemda)
            ->get(route('pemda.pencarian.index', ['q' => 'Dokumen']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('hasil.dokumen', 1)
                ->where('hasil.dokumen.0.nama', 'Dokumen Izin.pdf'));
    }

    public function test_pencarian_tanpa_kata_kunci_tidak_menampilkan_hasil(): void
    {
        $pemda = User::factory()->pemda()->create();

        $this->actingAs($pemda)
            ->get(route('pemda.pencarian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('q', '')
                ->has('hasil.dokumen', 0)
                ->has('hasil.events', 0));
    }

    public function test_peran_selain_pemda_tidak_boleh_mengakses_pencarian(): void
    {
        $user = User::factory()->vendor()->create();

        $this->actingAs($user)
            ->get(route('pemda.pencarian.index', ['q' => 'Festival']))
            ->assertForbidden();
    }
}
