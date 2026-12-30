<?php

namespace App\Http\Controllers\Api\V1\Eo;

use App\Http\Controllers\Controller;
use App\Http\Resources\LampiranResource;
use App\Models\Event;
use App\Models\Forum;
use App\Models\PesanForum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatDiskusiController extends Controller
{
    /** PBI-081: riwayat diskusi event milik EO. */
    public function index(Request $request, Event $event): JsonResponse
    {
        $eo = $request->user()->eo;

        abort_unless(
            $eo !== null && $eo->eo_id === $event->eo_id,
            403,
            'Anda bukan pemilik event ini.'
        );

        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'forum_id' => ['nullable', 'integer'],
            'urutan' => ['nullable', 'in:terlama,terbaru'],
        ]);

        $cari = $filter['cari'] ?? null;
        $forumId = $filter['forum_id'] ?? null;
        $arah = ($filter['urutan'] ?? 'terlama') === 'terbaru' ? 'desc' : 'asc';

        // Aktivitas 1: pembuatan topik.
        $topik = Forum::query()
            ->where('event_id', $event->event_id)
            ->when($forumId, fn ($query) => $query->whereKey($forumId))
            ->when($cari, fn ($query) => $query->where(
                fn ($sub) => $sub
                    ->whereLike('judul', "%{$cari}%")
                    ->orWhereLike('deskripsi', "%{$cari}%")
                    ->orWhereHas('pembuat', fn ($user) => $user->whereLike('name', "%{$cari}%"))
            ))
            ->with('pembuat')
            ->get()
            ->toBase()
            ->map(fn (Forum $forum) => [
                'id' => "topik-{$forum->forum_id}",
                'jenis' => 'topik_dibuat',
                'bobot' => 0,
                'nomor' => $forum->forum_id,
                'forum_id' => $forum->forum_id,
                'judul_topik' => $forum->judul,
                'isi' => $forum->deskripsi,
                'pelaku' => [
                    'name' => $forum->pembuat?->name,
                    'role' => $forum->pembuat?->role,
                ],
                'waktu' => $forum->tanggal_dibuat->toIso8601String(),
                'lampiran' => [],
            ]);

        // Aktivitas 2: pengiriman pesan beserta lampirannya.
        $pesan = PesanForum::query()
            ->whereHas('forum', fn ($query) => $query
                ->where('event_id', $event->event_id)
                ->when($forumId, fn ($sub) => $sub->whereKey($forumId)))
            ->when($cari, fn ($query) => $query->where(
                fn ($sub) => $sub
                    ->whereLike('isi_pesan', "%{$cari}%")
                    ->orWhereHas('pengirim', fn ($user) => $user->whereLike('name', "%{$cari}%"))
                    ->orWhereHas('lampiran', fn ($file) => $file->whereLike('nama_file', "%{$cari}%"))
            ))
            ->with('forum', 'pengirim', 'lampiran.pengunggah', 'lampiran.pesan')
            ->get()
            ->toBase()
            ->map(fn (PesanForum $item) => [
                'id' => "pesan-{$item->pesan_forum_id}",
                'jenis' => 'tanggapan',
                'bobot' => 1,
                'nomor' => $item->pesan_forum_id,
                'forum_id' => $item->forum_id,
                'judul_topik' => $item->forum->judul,
                'isi' => $item->isi_pesan,
                'pelaku' => [
                    'name' => $item->pengirim?->name,
                    'role' => $item->pengirim?->role,
                ],
                'waktu' => $item->waktu_kirim->toIso8601String(),
                'lampiran' => LampiranResource::collection($item->lampiran)->resolve($request),
            ]);

        $riwayat = $topik
            ->concat($pesan)
            ->sortBy([['waktu', $arah], ['bobot', $arah], ['nomor', $arah]])
            ->values();

        return response()->json([
            'data' => $riwayat,
            'meta' => [
                'total' => $riwayat->count(),
                // Untuk pilihan filter topik di frontend.
                'topik' => $event->forum()
                    ->orderBy('tanggal_dibuat')
                    ->get()
                    ->map(fn (Forum $forum) => [
                        'id' => $forum->forum_id,
                        'judul' => $forum->judul,
                    ]),
            ],
        ]);
    }
}
