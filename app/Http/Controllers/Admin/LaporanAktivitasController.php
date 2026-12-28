<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\RiwayatAktivitas;
use App\Services\LaporanAktivitasService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman tinjauan laporan aktivitas keseluruhan untuk Pengelola Platform
 * (Admin) pada F-13 / PBI-080.
 */
class LaporanAktivitasController extends Controller
{
    public function index(LaporanAktivitasService $laporan): Response
    {
        return Inertia::render('admin/laporan/Index', [
            'daftarJenis' => $laporan->daftarJenis(),
            'daftarEvent' => Event::query()
                ->orderBy('nama_event')
                ->get(['event_id', 'nama_event', 'status_event']),
            'daftarStatusEvent' => LaporanAktivitasService::STATUS_EVENT,
            'urutanAwal' => LaporanAktivitasService::URUTAN,
            'totalAktivitasTercatat' => RiwayatAktivitas::query()->count(),
        ]);
    }
}
