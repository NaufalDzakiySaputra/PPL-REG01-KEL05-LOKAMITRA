<?php

namespace App\Http\Controllers\Api\V1\Eo;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TugasController extends Controller
{
    /**
     * Menampilkan daftar tugas dari seluruh event milik EO yang login.
     */
    
/**
 * Menampilkan daftar tugas dan ringkasan progres seluruh event milik EO.
 */
public function index(Request $request): JsonResponse
{
    $eo = $request->user()->eo;

    abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

    $query = Tugas::query()
        ->whereHas('event', fn ($query) => $query
            ->where('eo_id', $eo->eo_id));

    // Menghitung seluruh tugas berdasarkan status, tanpa terpengaruh pagination.
    $jumlahStatus = (clone $query)
        ->selectRaw('status_tugas, COUNT(*) as total')
        ->groupBy('status_tugas')
        ->pluck('total', 'status_tugas');

    $ringkasan = [
        'belum_mulai' => (int) ($jumlahStatus[Tugas::STATUS_BELUM] ?? 0),
        'berjalan' => (int) ($jumlahStatus[Tugas::STATUS_BERJALAN] ?? 0),
        'selesai' => (int) ($jumlahStatus[Tugas::STATUS_SELESAI] ?? 0),
    ];

    $tugas = (clone $query)
        ->with(['event', 'penerima'])
        ->latest()
        ->paginate(10)
        ->through(fn (Tugas $item) => [
            'id' => $item->tugas_id,
            'judul' => $item->judul,
            'deskripsi' => $item->deskripsi,
            'tanggal_deadline' => $item->tanggal_deadline->toDateTimeString(),
            'status' => $item->status_tugas,
            'event' => [
                'id' => $item->event->event_id,
                'nama' => $item->event->nama_event,
            ],
            'penerima' => [
                'id' => $item->penerima->id,
                'nama' => $item->penerima->name,
                'role' => $item->penerima->role,
            ],
        ]);

    return response()->json([
        'data' => $tugas,
        'ringkasan' => $ringkasan,
    ]);
}


    /**
     * Menampilkan anggota event yang memenuhi syarat sebagai penerima tugas.
     */
    public function anggota(Request $request, int $event): JsonResponse
    {
        $eo = $request->user()->eo;

        abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

        $event = Event::query()
            ->where('event_id', $event)
            ->where('eo_id', $eo->eo_id)
            ->firstOrFail();

        $kategori = [
            User::ROLE_PEMDA => 'pemerintahDaerah',
            User::ROLE_VENDOR => 'vendor',
            User::ROLE_KOMUNITAS => 'komunitasLokal',
            User::ROLE_AKADEMISI => 'akademisi',
            User::ROLE_MEDIA => 'media',
        ];

        $anggota = KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->whereHas('akun', function ($query) use ($kategori) {
                $query->where('status_akun', User::STATUS_AKTIF)
                    ->where(function ($roleQuery) use ($kategori) {
                        foreach ($kategori as $role => $relation) {
                            $roleQuery->orWhere(function ($subQuery) use ($role, $relation) {
                                $subQuery->where('role', $role)
                                    ->whereHas($relation, fn ($profile) =>
                                        $profile->where('status_verifikasi', 'disetujui')
                                    );
                            });
                        }
                    });
            })
            ->with('akun')
            ->get()
            ->map(fn (KeanggotaanEvent $item) => [
                'id' => $item->akun->id,
                'nama' => $item->akun->name,
                'role' => $item->akun->role,
            ])
            ->values();

        return response()->json(['data' => $anggota]);
    }

    /**
     * Menyimpan tugas operasional baru.
     */
    public function store(Request $request): JsonResponse
    {
        $eo = $request->user()->eo;

        abort_if($eo === null, 403, 'Profil EO tidak ditemukan.');

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:event,event_id'],
            'penerima_akun_id' => ['required', 'integer', 'exists:users,id'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'tanggal_deadline' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $event = Event::query()
            ->where('event_id', $validated['event_id'])
            ->where('eo_id', $eo->eo_id)
            ->firstOrFail();

        $kategori = [
            User::ROLE_PEMDA => 'pemerintahDaerah',
            User::ROLE_VENDOR => 'vendor',
            User::ROLE_KOMUNITAS => 'komunitasLokal',
            User::ROLE_AKADEMISI => 'akademisi',
            User::ROLE_MEDIA => 'media',
        ];

        $penerimaValid = KeanggotaanEvent::query()
            ->where('event_id', $event->event_id)
            ->where('akun_id', $validated['penerima_akun_id'])
            ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
            ->whereHas('akun', function ($query) use ($kategori) {
                $query->where('status_akun', User::STATUS_AKTIF)
                    ->where(function ($roleQuery) use ($kategori) {
                        foreach ($kategori as $role => $relation) {
                            $roleQuery->orWhere(function ($subQuery) use ($role, $relation) {
                                $subQuery->where('role', $role)
                                    ->whereHas($relation, fn ($profile) =>
                                        $profile->where('status_verifikasi', 'disetujui')
                                    );
                            });
                        }
                    });
            })
            ->exists();

        if (! $penerimaValid) {
            return response()->json([
                'message' => 'Penerima harus merupakan stakeholder aktif dengan profil disetujui dan keanggotaan event yang diterima.',
                'errors' => [
                    'penerima_akun_id' => [
                        'Penerima tidak memenuhi persyaratan.',
                    ],
                ],
            ], 422);
        }

        $tugas = Tugas::create([
            'event_id' => $event->event_id,
            'penerima_akun_id' => $validated['penerima_akun_id'],
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'tanggal_deadline' => $validated['tanggal_deadline'],
            'status_tugas' => Tugas::STATUS_BELUM,
        ]);

        $tugas->load(['event', 'penerima']);

        return response()->json([
            'message' => 'Tugas berhasil dibuat.',
            'data' => [
                'id' => $tugas->tugas_id,
                'judul' => $tugas->judul,
                'deskripsi' => $tugas->deskripsi,
                'tanggal_deadline' => $tugas->tanggal_deadline->toDateTimeString(),
                'status' => $tugas->status_tugas,
                'event' => [
                    'id' => $tugas->event->event_id,
                    'nama' => $tugas->event->nama_event,
                ],
                'penerima' => [
                    'id' => $tugas->penerima->id,
                    'nama' => $tugas->penerima->name,
                    'role' => $tugas->penerima->role,
                ],
            ],
        ], 201);
    }
}
