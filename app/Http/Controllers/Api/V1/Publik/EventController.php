<?php

namespace App\Http\Controllers\Api\V1\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventPublikResource;
use App\Models\DokumenEvent;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', '');
        $kota = (string) $request->query('kota', '');
        $urut = $request->query('urut') === 'terbaru'
            ? 'terbaru'
            : 'terdekat';

        $query = Event::query()
            ->tersediaUmum()
            ->withCount([
                'keanggotaan as keanggotaan_count' => fn ($k) => $k
                    ->stakeholder()
                    ->where(
                        'status_keanggotaan',
                        KeanggotaanEvent::STATUS_DITERIMA
                    ),
            ]);

        if ($q !== '') {
            $query->where(function ($w) use ($q): void {
                $w->where('nama_event', 'like', "%{$q}%")
                    ->orWhere('lokasi', 'like', "%{$q}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kategori_event', $kategori);
        }

        if ($kota !== '') {
            $query->where('lokasi', 'like', "%{$kota}");
        }

        $urut === 'terbaru'
            ? $query->orderByDesc('created_at')
            : $query->orderBy('tanggal_mulai');

        return EventPublikResource::collection(
            $query->paginate(9)
        );
    }

    public function show(Event $event): JsonResponse
    {
        abort_unless(
            $event->status_event === Event::STATUS_DIPUBLIKASIKAN
                && $event->tanggal_selesai->endOfDay()->isFuture(),
            404
        );

        return response()->json([
            'data' => new EventPublikResource(
                $this->muatInformasiPublik($event)
            ),
        ]);
    }

    /**
     * Memuat informasi event yang boleh ditampilkan
     * kepada pengunjung umum.
     *
     * Dokumen permohonan izin tidak boleh ditampilkan.
     */
    private function muatInformasiPublik(Event $event): Event
    {
        return $event->load([
            'timeline' => fn ($q) => $q->orderBy('waktu_mulai'),

            'dokumen' => fn ($q) => $q
                ->whereIn(
                    'jenis',
                    DokumenEvent::DAFTAR_JENIS_PUBLIK
                )
                ->orderBy('nama_dokumen'),

            'kontakDarurat' => fn ($q) => $q
                ->orderBy('kontak_darurat_event_id'),
        ]);
    }
}
