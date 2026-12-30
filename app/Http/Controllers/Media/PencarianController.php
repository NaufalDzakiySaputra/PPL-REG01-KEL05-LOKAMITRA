<?php

namespace App\Http\Controllers\Media;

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
 * Pencarian informasi event dan materi publikasi untuk Media
 * (F-15 / PBI-096). Materi promosi hanya ditampilkan pada event yang
 * keanggotaan Media telah diterima.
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
        /** @var User $media */
        $media = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));

        $events = collect();
        $materiPublikasi = collect();

        if ($kataKunci !== '') {
            $cari = '%'.$kataKunci.'%';

            $events = $this->queryEventDapatDiakses($media)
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
                    'href' => route('media.events.show', $item->event_id, false),
                ]);

            $eventIdsDiterima = KeanggotaanEvent::query()
                ->where('akun_id', $media->id)
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
                ->whereHas('event', fn (Builder $event) => $event
                    ->whereIn('status_event', self::STATUS_EVENT_DAPAT_DIAKSES))
                ->pluck('event_id');

            $materiPublikasi = DokumenEvent::query()
                ->whereIn('event_id', $eventIdsDiterima)
                ->where('jenis', DokumenEvent::JENIS_MATERI_PROMOSI)
                ->where(function (Builder $query) use ($cari) {
                    $query->where('nama_dokumen', 'like', $cari)
                        ->orWhereHas('event', fn (Builder $event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->with('event')
                ->latest('tanggal_upload')
                ->get()
                ->map(function (DokumenEvent $item) {
                    $event = $item->event;

                    return [
                        'id' => $item->dokumen_event_id,
                        'nama' => $item->nama_dokumen,
                        'event' => $event instanceof Event ? $event->nama_event : null,
                        'tanggal' => FormatTanggal::iso($item->tanggal_upload),
                        'url' => route(
                            'api.v1.media.events.materi-promosi.download',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        ),
                    ];
                });
        }

        return Inertia::render('media/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'events' => $events,
                'materi_publikasi' => $materiPublikasi,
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
