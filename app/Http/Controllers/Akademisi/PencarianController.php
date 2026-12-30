<?php

namespace App\Http\Controllers\Akademisi;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use App\Support\FormatTanggal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pencarian dokumen dan informasi kegiatan untuk Akademisi
 * (F-15 / PBI-095). Kajian hanya ditampilkan bagi anggota event yang diterima;
 * dokumen publik mengikuti akses informasi event Akademisi.
 */
class PencarianController extends Controller
{
    private const STATUS_EVENT_DAPAT_DIAKSES = [
        Event::STATUS_DIPUBLIKASIKAN,
        Event::STATUS_DITUTUP,
        Event::STATUS_DIARSIPKAN,
    ];

    public function index(Request $request): Response
    {
        /** @var User $akademisi */
        $akademisi = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));

        $dokumen = collect();
        $kegiatan = collect();

        if ($kataKunci !== '') {
            $cari = '%'.$kataKunci.'%';

            $eventIdsDapatDiakses = $this->queryEventDapatDiakses($akademisi)
                ->pluck('event_id');

            $eventIdsDiterima = KeanggotaanEvent::query()
                ->where('akun_id', $akademisi->id)
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
                ->whereHas('event', fn (Builder $event) => $event
                    ->whereIn('status_event', self::STATUS_EVENT_DAPAT_DIAKSES))
                ->pluck('event_id');

            $dokumen = DokumenEvent::query()
                ->whereIn('event_id', $eventIdsDapatDiakses)
                ->where(function (Builder $query) use ($eventIdsDiterima) {
                    $query->whereIn('jenis', DokumenEvent::DAFTAR_JENIS_PUBLIK)
                        ->orWhere(function (Builder $kajian) use ($eventIdsDiterima) {
                            $kajian->where('jenis', DokumenEvent::JENIS_KAJIAN)
                                ->whereIn('event_id', $eventIdsDiterima);
                        });
                })
                ->where(function (Builder $query) use ($cari) {
                    $query->where('nama_dokumen', 'like', $cari)
                        ->orWhereHas('event', fn (Builder $event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->with('event')
                ->latest('tanggal_upload')
                ->get()
                ->filter(function (DokumenEvent $item) {
                    if ($item->jenis === DokumenEvent::JENIS_KAJIAN) {
                        return DokumenEvent::query()
                            ->kajianAkademisiSah($item->event_id)
                            ->whereKey($item->dokumen_event_id)
                            ->exists();
                    }

                    return true;
                })
                ->map(function (DokumenEvent $item) {
                    $event = $item->event;
                    $url = $item->jenis === DokumenEvent::JENIS_KAJIAN
                        ? route(
                            'api.v1.events.dokumen-kajian.download',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        )
                        : route(
                            'events.dokumen',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        );

                    return [
                        'id' => $item->dokumen_event_id,
                        'nama' => $item->nama_dokumen,
                        'jenis' => $item->jenis,
                        'event' => $event instanceof Event ? $event->nama_event : null,
                        'tanggal' => FormatTanggal::iso($item->tanggal_upload),
                        'url' => $url,
                    ];
                })
                ->values();

            $kegiatan = $this->queryEventDapatDiakses($akademisi)
                ->where(function (Builder $query) use ($cari) {
                    $query->where('nama_event', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhere('lokasi', 'like', $cari)
                        ->orWhere('kategori_event', 'like', $cari);
                })
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(fn (Event $item) => [
                    'id' => $item->event_id,
                    'nama' => $item->nama_event,
                    'deskripsi' => $item->deskripsi,
                    'lokasi' => $item->lokasi,
                    'kategori' => $item->kategori_event,
                    'tanggal_mulai' => FormatTanggal::tanggal($item->tanggal_mulai),
                    'tanggal_selesai' => FormatTanggal::tanggal($item->tanggal_selesai),
                    'href' => route('akademisi.events.show', $item->event_id, false),
                ]);
        }

        return Inertia::render('akademisi/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'dokumen' => $dokumen,
                'kegiatan' => $kegiatan,
            ],
        ]);
    }

    /**
     * @return Builder<Event>
     */
    private function queryEventDapatDiakses(User $user): Builder
    {
        return Event::query()->where(function (Builder $query) use ($user): void {
            $query->tersediaUmum()
                ->orWhere(function (Builder $anggota) use ($user): void {
                    $anggota->whereIn('status_event', self::STATUS_EVENT_DAPAT_DIAKSES)
                        ->whereHas('keanggotaan', function (Builder $keanggotaan) use ($user): void {
                            $keanggotaan->where('akun_id', $user->id)
                                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA);
                        });
                });
        });
    }
}
