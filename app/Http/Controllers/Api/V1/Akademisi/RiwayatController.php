<?php

namespace App\Http\Controllers\Api\V1\Akademisi;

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
    /** PBI-086: riwayat dokumen kajian dan aktivitas pendampingan. */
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

        $dokumen = DokumenEvent::query()
            ->whereIn('event_id', $ids)
            ->where('jenis', DokumenEvent::JENIS_KAJIAN)
            ->where('pengunggah_akun_id', $user->id)
            ->get();

        foreach ($dokumen as $file) {
            $tambah(
                "dokumen-{$file->dokumen_event_id}",
                'dokumen',
                $file->event_id,
                'Mengunggah dokumen kajian',
                $file->nama_dokumen,
                $file->tanggal_upload,
                route('api.v1.events.dokumen-kajian.download', [$file->event_id, $file->dokumen_event_id], false),
            );
        }

        $topik = Forum::query()
            ->whereIn('event_id', $ids)
            ->where('pembuat_akun_id', $user->id)
            ->get();

        foreach ($topik as $forum) {
            $tambah("topik-{$forum->forum_id}", 'pendampingan', $forum->event_id, "Membuat topik: {$forum->judul}", $forum->deskripsi, $forum->tanggal_dibuat);
        }

        $pesan = PesanForum::query()
            ->where('pengirim_akun_id', $user->id)
            ->whereHas('forum', fn ($q) => $q->whereIn('event_id', $ids))
            ->with('forum')
            ->get();

        foreach ($pesan as $item) {
            $tambah("pesan-{$item->pesan_forum_id}", 'pendampingan', $item->forum->event_id, "Memberi tanggapan: {$item->forum->judul}", $item->isi_pesan, $item->waktu_kirim);
        }

        // Unggahan dan diskusi sudah diambil dari tabel aslinya.
        $log = RiwayatAktivitas::query()
            ->whereIn('event_id', $ids)
            ->where('akun_id', $user->id)
            ->where('jenis_aktivitas', '!=', 'dokumen_diunggah')
            ->where('jenis_aktivitas', 'not like', 'diskusi%')
            ->get();

        foreach ($log as $item) {
            $tambah("log-{$item->riwayat_id}", 'pendampingan', $item->event_id, $item->deskripsi, null, $item->waktu_aktivitas);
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
