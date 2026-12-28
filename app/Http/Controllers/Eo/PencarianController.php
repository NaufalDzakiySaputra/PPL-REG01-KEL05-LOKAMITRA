<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\DokumenEvent;
use App\Models\Eo;
use App\Models\Event;
use App\Models\PesanChat;
use App\Models\Tugas;
use App\Services\AksesKesepakatanEventService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PencarianController extends Controller
{
    public function index(
        Request $request,
        AksesKesepakatanEventService $akses
    ): Response {
        $eo = Eo::query()
            ->where('akun_id', $request->user()->id)
            ->firstOrFail();

        $kataKunci = trim((string) $request->query('q', ''));

        $dokumen = collect();
        $tugas = collect();
        $pesan = collect();

        if ($kataKunci !== '') {
            $cari = '%'.$kataKunci.'%';

            $eventIds = Event::query()
                ->where('eo_id', $eo->eo_id)
                ->pluck('event_id');

            $dokumen = DokumenEvent::query()
                ->whereIn('event_id', $eventIds)
                ->where(function ($query) use ($cari) {
                    $query->where('nama_dokumen', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->where(function ($query) {
                    $query->where('jenis', DokumenEvent::JENIS_SURAT_IZIN)
                        ->orWhere('jenis', DokumenEvent::JENIS_KESEPAKATAN)
                        ->orWhere('jenis', DokumenEvent::JENIS_KAJIAN)
                        ->orWhere('jenis', DokumenEvent::JENIS_MATERI_PROMOSI);
                })
                ->with(['event', 'pengunggah'])
                ->latest('tanggal_upload')
                ->get()
                ->filter(function (DokumenEvent $item) use ($akses) {
                    if ($item->jenis === DokumenEvent::JENIS_KESEPAKATAN) {
                        return $item->pengunggah !== null
                            && $akses->vendorSudahDisepakati(
                                $item->pengunggah,
                                $item->event
                            );
                    }

                    if ($item->jenis === DokumenEvent::JENIS_KAJIAN) {
                        return DokumenEvent::query()
                            ->kajianAkademisiSah($item->event_id)
                            ->whereKey($item->dokumen_event_id)
                            ->exists();
                    }

                    return true;
                })
                ->map(function (DokumenEvent $item) {
                    $url = match ($item->jenis) {
                        DokumenEvent::JENIS_SURAT_IZIN => route(
                            'eo.events.surat-izin.download',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        ),
                        DokumenEvent::JENIS_KESEPAKATAN => route(
                            'eo.events.dokumen-kesepakatan.download',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        ),
                        DokumenEvent::JENIS_KAJIAN => route(
                            'api.v1.events.dokumen-kajian.download',
                            [$item->event_id, $item->dokumen_event_id],
                            false
                        ),
                        default => null,
                    };

                    return [
                        'id' => $item->dokumen_event_id,
                        'nama' => $item->nama_dokumen,
                        'jenis' => $item->jenis,
                        'event' => $item->event?->nama_event,
                        'tanggal' => $item->tanggal_upload?->toIso8601String(),
                        'url' => $url,
                    ];
                })
                ->values();

            $tugas = Tugas::query()
                ->whereHas('event', fn ($event) => $event
                    ->where('eo_id', $eo->eo_id))
                ->where(function ($query) use ($cari) {
                    $query->where('judul', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari))
                        ->orWhereHas('penerima', fn ($penerima) => $penerima
                            ->where('name', 'like', $cari));
                })
                ->with(['event', 'penerima'])
                ->latest()
                ->get()
                ->map(fn (Tugas $item) => [
                    'id' => $item->tugas_id,
                    'judul' => $item->judul,
                    'event' => $item->event?->nama_event,
                    'penerima' => $item->penerima?->name,
                    'status' => $item->status_tugas,
                    'deadline' => $item->tanggal_deadline?->toIso8601String(),
                ]);

            $pesan = PesanChat::query()
                ->whereHas('grupChat.event', fn ($event) => $event
                    ->where('eo_id', $eo->eo_id)
                    ->whereIn('status_event', [
                        Event::STATUS_DIPUBLIKASIKAN,
                        Event::STATUS_DITUTUP,
                        Event::STATUS_DIARSIPKAN,
                    ]))
                ->where('isi_pesan', 'like', $cari)
                ->with(['grupChat.event', 'pengirim'])
                ->latest('waktu_kirim')
                ->get()
                ->map(fn (PesanChat $item) => [
                    'id' => $item->pesan_chat_id,
                    'isi' => $item->isi_pesan,
                    'event' => $item->grupChat?->event?->nama_event,
                    'grup' => $item->grupChat?->nama_grup,
                    'pengirim' => $item->pengirim?->name,
                    'tanggal' => $item->waktu_kirim?->toIso8601String(),
                ]);
        }

        return Inertia::render('eo/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'dokumen' => $dokumen,
                'tugas' => $tugas,
                'pesan' => $pesan,
            ],
        ]);
    }
}
