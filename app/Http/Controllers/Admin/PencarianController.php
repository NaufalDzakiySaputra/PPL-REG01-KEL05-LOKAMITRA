<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Eo;
use App\Models\Event;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use App\Support\FormatTanggal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pencarian data event dan aktivitas untuk Pengelola Platform (F-15 / PBI-091).
 */
class PencarianController extends Controller
{
    public function index(Request $request): Response
    {
        $kataKunci = trim((string) $request->query('q', ''));

        $events = collect();
        $aktivitas = collect();

        if ($kataKunci !== '') {
            $cari = '%'.$kataKunci.'%';

            $events = Event::query()
                ->with('eo')
                ->where(function ($query) use ($cari) {
                    $query->where('nama_event', 'like', $cari)
                        ->orWhere('deskripsi', 'like', $cari)
                        ->orWhere('lokasi', 'like', $cari)
                        ->orWhere('kategori_event', 'like', $cari)
                        ->orWhereHas('eo', fn ($eo) => $eo
                            ->where('nama_eo_organisasi', 'like', $cari));
                })
                ->orderBy('tanggal_mulai')
                ->get()
                ->map(function (Event $item) {
                    $eo = $item->eo;

                    return [
                        'id' => $item->event_id,
                        'nama' => $item->nama_event,
                        'kategori' => $item->kategori_event,
                        'lokasi' => $item->lokasi,
                        'eo' => $eo instanceof Eo ? $eo->nama_eo_organisasi : null,
                        'status' => $item->status_event,
                        'tanggal_mulai' => FormatTanggal::tanggal($item->tanggal_mulai),
                        'tanggal_selesai' => FormatTanggal::tanggal($item->tanggal_selesai),
                        'href' => route('admin.events.show', $item->event_id, false),
                    ];
                });

            $aktivitas = RiwayatAktivitas::query()
                ->with(['akun', 'event'])
                ->where(function ($query) use ($cari) {
                    $query->where('deskripsi', 'like', $cari)
                        ->orWhere('jenis_aktivitas', 'like', $cari)
                        ->orWhereHas('akun', fn ($akun) => $akun
                            ->where('name', 'like', $cari))
                        ->orWhereHas('event', fn ($event) => $event
                            ->where('nama_event', 'like', $cari));
                })
                ->latest('waktu_aktivitas')
                ->get()
                ->map(function (RiwayatAktivitas $item) {
                    $akun = $item->akun;
                    $event = $item->event;

                    return [
                        'id' => $item->riwayat_id,
                        'jenis' => $item->jenis_aktivitas,
                        'deskripsi' => $item->deskripsi,
                        'pelaku' => $akun instanceof User ? $akun->name : null,
                        'event_id' => $item->event_id,
                        'event' => $event instanceof Event ? $event->nama_event : null,
                        'waktu' => FormatTanggal::iso($item->waktu_aktivitas),
                    ];
                });
        }

        return Inertia::render('admin/pencarian/Index', [
            'q' => $kataKunci,
            'hasil' => [
                'events' => $events,
                'aktivitas' => $aktivitas,
            ],
        ]);
    }
}
