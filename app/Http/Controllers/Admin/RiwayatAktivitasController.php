<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\RiwayatAktivitas;
use Inertia\Inertia;
use Inertia\Response;

class RiwayatAktivitasController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/riwayat/Index', [
            'daftarJenis' => RiwayatAktivitas::query()->distinct()
                ->orderBy('jenis_aktivitas')->pluck('jenis_aktivitas'),
            'daftarEvent' => Event::query()->orderBy('nama_event')
                ->get(['event_id', 'nama_event']),
        ]);
    }
}
