<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PencarianController extends Controller
{
    public function index(Request $request): Response
    {
        $vendor = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));

        $events = collect();
        $tugas = collect();

        if ($kataKunci !== '') {
            $cari = '%' . $kataKunci . '%';

            // Event publik yang belum berakhir atau event yang
            // keanggotaannya sudah diterima oleh Vendor.
            $batasiAksesEvent = function ($query) use ($vendor) {
                $query->where(function ($akses) use ($vendor) {
                    $akses->tersediaUmum()
                        ->orWhere(function ($anggota) use ($vendor) {
                            $anggota
                                ->whereIn('status_event', [
                                    Event::STATUS_DIPUBLIKASIKAN,
                                    Event::STATUS_DITUTUP,
                                    Event::STATUS_DIARSIPKAN,
                                ])
                                ->whereHas('keanggotaan', function ($keanggotaan) use ($vendor) {
                                    $keanggotaan
                                        ->where('akun_id', $vendor->id)
                                        ->where(
                                            'status_keanggotaan',
                                            KeanggotaanEvent::STATUS_DITERIMA
                                        );
                                });
                        });
                });
            };

            $events = Event::query()
                ->where($batasiAksesEvent)
                ->where(function ($query) use ($cari) {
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
                    'tanggal_mulai' => $item->tanggal_mulai?->toDateString(),
                    'tanggal_selesai' => $item->tanggal_selesai?->toDateString(),
                    'href' => route('vendor.events.show', $item->event_id, false),
                ]);

            $tugas = Tugas::query()
                ->where('penerima_akun_id', $vendor->id)
                ->where(function ($query) use ($cari) {
                    $query->where('judul', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->whereHas('event', $batasiAksesEvent)
                ->with('event')
                ->orderBy('tanggal_deadline')
                ->get()
                ->map(fn (Tugas $item) => [
                    'id' => $item->tugas_id,
                    'judul' => $item->judul,
                    'deskripsi' => $item->deskripsi,
                    'event' => $item->event?->nama_event,
                    'status' => $item->status_tugas,
                    'deadline' => $item->tanggal_deadline?->toIso8601String(),
                    'href' => route('vendor.events.show', $item->event_id, false),
                ]);
        }

        return Inertia::render('vendor/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'events' => $events,
                'tugas' => $tugas,
            ],
        ]);
    }
}
