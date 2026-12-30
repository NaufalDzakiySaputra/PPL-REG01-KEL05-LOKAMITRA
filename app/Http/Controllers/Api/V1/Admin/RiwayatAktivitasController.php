<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\RiwayatAktivitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatAktivitasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'jenis' => ['nullable', 'string', 'max:100'],
            'event_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $log = RiwayatAktivitas::query()
            ->with(['akun:id,name,role', 'event:event_id,nama_event'])
            ->when($filter['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis_aktivitas', $jenis))
            ->when($filter['event_id'] ?? null, fn ($query, $id) => $query->where('event_id', $id))
            ->when($filter['q'] ?? null, fn ($query, $q) => $query->where(fn ($cari) => $cari
                ->where('deskripsi', 'like', "%{$q}%")
                ->orWhereHas('akun', fn ($akun) => $akun->where('name', 'like', "%{$q}%"))
                ->orWhereHas('event', fn ($event) => $event->where('nama_event', 'like', "%{$q}%"))))
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('riwayat_id')
            ->paginate(15)
            ->through(fn (RiwayatAktivitas $r) => [
                'id' => $r->riwayat_id,
                'jenis' => $r->jenis_aktivitas,
                'deskripsi' => $r->deskripsi,
                'pelaku' => $r->akun?->name,
                'peran' => $r->akun?->role,
                'event' => $r->event?->nama_event,
                'waktu' => $r->waktu_aktivitas?->toIso8601String(),
            ]);

        return response()->json($log);
    }
}
