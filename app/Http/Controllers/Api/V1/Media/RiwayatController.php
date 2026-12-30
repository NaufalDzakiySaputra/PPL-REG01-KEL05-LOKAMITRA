<?php

namespace App\Http\Controllers\Api\V1\Media;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Forum;
use App\Models\PesanForum;
use App\Models\RiwayatAktivitas;
use App\Services\ForumAksesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    /** PBI-087: riwayat materi publikasi dan koordinasi. */
    public function index(Request $request, ForumAksesService $akses): JsonResponse
    {
        $user = $request->user();
        $filter = $request->validate(['event_id' => ['nullable', 'integer']]);

        $events = $akses->eventsDiikuti($user)->keyBy('event_id');
        $ids = $events->keys()->all();

        if (isset($filter['event_id'])) {
            abort_unless(
                $events->has((int) $filter['event_id']),
                403,
                'Anda tidak memiliki akses ke event ini.'
            );
            $ids = [(int) $filter['event_id']];
        }

        $riwayat = collect();
        $tambah = function (string $id, string $kategori, int $eventId, string $aktivitas, ?string $isi, $waktu, ?string $unduh = null) use ($riwayat, $events) {
            $riwayat->push([
                'id' => $id,
                'kategori' => $kategori,
                'event' => $events[$eventId]->nama_event,
                'aktivitas' => $aktivitas,
                'isi' => $isi,
                'waktu' => $waktu->toIso8601String(),
                'unduh_url' => $unduh,
            ]);
        };

        $materi = DokumenEvent::query()
            ->materiPromosiEvent()
            ->whereIn('event_id', $ids)
            ->get();

        foreach ($materi as $file) {
            $tambah(
                "materi-{$file->dokumen_event_id}",
                'materi',
                $file->event_id,
                'Materi publikasi dibagikan oleh EO',
                $file->nama_dokumen,
                $file->tanggal_upload,
                route('api.v1.media.events.materi-promosi.download', [$file->event_id, $file->dokumen_event_id], false),
            );
        }

        $unduhan = RiwayatAktivitas::query()
            ->whereIn('event_id', $ids)
            ->where('akun_id', $user->id)
            ->where('jenis_aktivitas', 'materi_diunduh')
            ->get();

        foreach ($unduhan as $item) {
            $tambah("unduh-{$item->riwayat_id}", 'materi', $item->event_id, $item->deskripsi, null, $item->waktu_aktivitas);
        }

        $topik = Forum::query()->whereIn('event_id', $ids)->with('pembuat')->get();

        foreach ($topik as $forum) {
            $nama = $forum->pembuat?->name ?? 'Pengguna';
            $tambah("topik-{$forum->forum_id}", 'koordinasi', $forum->event_id, "{$nama} membuat topik: {$forum->judul}", $forum->deskripsi, $forum->tanggal_dibuat);
        }

        $pesan = PesanForum::query()
            ->whereHas('forum', fn ($q) => $q->whereIn('event_id', $ids))
            ->with('forum', 'pengirim')
            ->get();

        foreach ($pesan as $item) {
            $nama = $item->pengirim?->name ?? 'Pengguna';
            $tambah("pesan-{$item->pesan_forum_id}", 'koordinasi', $item->forum->event_id, "{$nama} menanggapi: {$item->forum->judul}", $item->isi_pesan, $item->waktu_kirim);
        }

        return response()->json([
            'data' => $riwayat->sortByDesc('waktu')->values(),
            'meta' => [
                'events' => $events->values()->map(fn ($event) => [
                    'id' => $event->event_id,
                    'nama' => $event->nama_event,
                ]),
            ],
        ]);
    }
}
