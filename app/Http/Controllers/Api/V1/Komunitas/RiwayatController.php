<?php

namespace App\Http\Controllers\Api\V1\Komunitas;

use App\Http\Controllers\Controller;
use App\Http\Resources\LampiranResource;
use App\Models\Event;
use App\Models\Forum;
use App\Models\KeanggotaanEvent;
use App\Models\PesanForum;
use App\Models\RiwayatAktivitas;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    /** PBI-085: riwayat diskusi dan tugas komunitas pada event yang diikuti. */
    public function index(Request $request, Event $event): JsonResponse
    {
        $user = $request->user();

        $ikut = KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $user->id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->exists();

        abort_unless($ikut, 403, 'Anda tidak mengikuti event ini.');

        $filter = $request->validate([
            'kategori' => ['nullable', 'in:diskusi,tugas'],
        ]);
        $kategori = $filter['kategori'] ?? null;

        $riwayat = collect();

        if ($kategori !== 'tugas') {
            $topik = Forum::query()
                ->where('event_id', $event->event_id)
                ->with('pembuat')
                ->get();

            foreach ($topik as $forum) {
                $riwayat->push([
                    'id' => "topik-{$forum->forum_id}",
                    'kategori' => 'diskusi',
                    'aktivitas' => "Topik dibuat: {$forum->judul}",
                    'pelaku' => $forum->pembuat?->name,
                    'isi' => $forum->deskripsi,
                    'status' => null,
                    'waktu' => $forum->tanggal_dibuat->toIso8601String(),
                    'lampiran' => [],
                ]);
            }

            $pesan = PesanForum::query()
                ->whereHas('forum', fn ($q) => $q->where('event_id', $event->event_id))
                ->with('forum', 'pengirim', 'lampiran.pengunggah', 'lampiran.pesan')
                ->get();

            foreach ($pesan as $item) {
                $riwayat->push([
                    'id' => "pesan-{$item->pesan_forum_id}",
                    'kategori' => 'diskusi',
                    'aktivitas' => "Tanggapan pada: {$item->forum->judul}",
                    'pelaku' => $item->pengirim?->name,
                    'isi' => $item->isi_pesan,
                    'status' => null,
                    'waktu' => $item->waktu_kirim->toIso8601String(),
                    'lampiran' => LampiranResource::collection($item->lampiran)->resolve($request),
                ]);
            }
        }

        if ($kategori !== 'diskusi') {
            $tugas = Tugas::query()
                ->where('event_id', $event->event_id)
                ->where('penerima_akun_id', $user->id)
                ->get();

            foreach ($tugas as $item) {
                $riwayat->push([
                    'id' => "tugas-{$item->tugas_id}",
                    'kategori' => 'tugas',
                    'aktivitas' => "Tugas diterima: {$item->judul}",
                    'pelaku' => $event->eo?->akun?->name,
                    'isi' => 'Tenggat: '.$item->tanggal_deadline->format('d-m-Y H:i'),
                    'status' => str_replace('_', ' ', $item->status_tugas),
                    'waktu' => $item->created_at->toIso8601String(),
                    'lampiran' => [],
                ]);
            }

            $log = RiwayatAktivitas::query()
                ->where('event_id', $event->event_id)
                ->where('akun_id', $user->id)
                ->where('jenis_aktivitas', 'tugas_status_diperbarui')
                ->get();

            foreach ($log as $item) {
                $riwayat->push([
                    'id' => "log-{$item->riwayat_id}",
                    'kategori' => 'tugas',
                    'aktivitas' => $item->deskripsi,
                    'pelaku' => $user->name,
                    'isi' => null,
                    'status' => null,
                    'waktu' => $item->waktu_aktivitas->toIso8601String(),
                    'lampiran' => [],
                ]);
            }
        }

        return response()->json([
            'data' => $riwayat->sortBy('waktu')->values(),
        ]);
    }
}
