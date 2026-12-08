<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesanChatResource;
use App\Models\DivisiEvent;
use App\Models\Event;
use App\Models\GrupChat;
use App\Models\KeanggotaanEvent;
use App\Models\User;
use App\Services\ChatAksesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Inertia group chat event/divisi (F-08 / PBI-049). Route dibuat per
 * role agar menu "Group Chat" di RoleMenuService otomatis aktif, tetapi
 * komponen halamannya dipakai bersama enam peran.
 */
class HalamanChatController extends Controller
{
    public function index(Request $request, ChatAksesService $akses): Response
    {
        $user = $request->user();
        $events = $akses->eventsBisaDikelola($user);

        return Inertia::render('chat/Index', [
            'path' => '/'.$request->path(),
            'awalan' => $user->role,
            'bolehBuatRuang' => $user->role === User::ROLE_EO,
            'events' => $events->map(fn (Event $event) => [
                'id' => $event->event_id,
                'nama' => $event->nama_event,
                'divisi' => $event->divisi()
                    ->orderBy('nama_divisi')
                    ->get()
                    ->map(fn (DivisiEvent $divisi) => [
                        'id' => $divisi->divisi_event_id,
                        'nama' => $divisi->nama_divisi,
                    ])
                    ->values(),
                'anggota' => $akses->anggotaEvent($event)
                    ->map(fn (KeanggotaanEvent $anggota) => [
                        'id' => $anggota->akun->id,
                        'nama' => $anggota->akun->name,
                        'peran' => $anggota->akun->role,
                    ])
                    ->values(),
            ])->values(),
            'ruang' => $akses->ruangUntuk($user)
                ->map(fn (GrupChat $grup) => $this->ringkasRuang($grup, $user))
                ->values(),
        ]);
    }

    public function show(Request $request, GrupChat $grup, ChatAksesService $akses): Response
    {
        $akses->pastikanBolehMengakses($request->user(), $grup);

        $grup->loadMissing([
            'event',
            'divisi.anggota',
            'pesan.pengirim',
        ]);

        $anggota = $grup->divisi
            ? $grup->divisi->anggota
            : $akses->anggotaEvent($grup->event)->pluck('akun');

        return Inertia::render('chat/Show', [
            'path' => '/'.$request->path(),
            'awalan' => $request->user()->role,
            'bolehKirim' => $grup->event->status_event === Event::STATUS_DIPUBLIKASIKAN,
            'ruang' => [
                'id' => $grup->grup_chat_id,
                'nama' => $grup->nama_grup,
                'event' => [
                    'id' => $grup->event->event_id,
                    'nama' => $grup->event->nama_event,
                ],
                'divisi' => $grup->divisi?->nama_divisi,
                'anggota' => $anggota
                    ->map(fn (User $akun) => [
                        'id' => $akun->id,
                        'nama' => $akun->name,
                        'peran' => $akun->role,
                    ])
                    ->values(),
            ],
            // Urut lama ke baru supaya percakapan terbaca dari atas.
            'pesan' => PesanChatResource::collection(
                $grup->pesan->sortBy('waktu_kirim')->values(),
            )->resolve($request),
        ]);
    }

    public function store(Request $request, ChatAksesService $akses): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:event,event_id'],
            'nama_grup' => ['required', 'string', 'max:100'],
            'lingkup' => ['required', 'in:event,divisi'],
            'nama_divisi' => ['required_if:lingkup,divisi', 'nullable', 'string', 'max:100'],
            'anggota' => ['exclude_unless:lingkup,divisi', 'required', 'array', 'min:1'],
            'anggota.*' => ['integer', 'exists:users,id'],
        ]);

        $user = $request->user();
        $event = Event::findOrFail($data['event_id']);
        $akses->pastikanBolehMembuat($user, $event);

        $divisiId = null;

        if ($data['lingkup'] === 'divisi') {
            $anggotaIds = array_values(array_unique($data['anggota'] ?? []));
            $anggotaSah = $akses->anggotaEvent($event)->pluck('akun_id')->all();

            if (array_diff($anggotaIds, $anggotaSah) !== []) {
                throw ValidationException::withMessages([
                    'anggota' => 'Anggota divisi harus peserta event yang sudah diterima.',
                ]);
            }

            $divisi = DivisiEvent::firstOrCreate([
                'event_id' => $event->event_id,
                'nama_divisi' => $data['nama_divisi'],
            ]);

            // Tambah anggota tanpa menghapus anggota divisi yang sudah ada.
            $divisi->anggota()->syncWithoutDetaching($anggotaIds);
            $divisiId = $divisi->divisi_event_id;
        }

        $grup = GrupChat::create([
            'event_id' => $event->event_id,
            'divisi_event_id' => $divisiId,
            'nama_grup' => $data['nama_grup'],
            'tanggal_dibuat' => now(),
        ]);

        return redirect()
            ->route($user->role.'.chat.show', $grup->grup_chat_id)
            ->with('status', 'Ruang chat berhasil dibuat.');
    }

    private function ringkasRuang(GrupChat $grup, User $user): array
    {
        $terakhir = $grup->pesan->first();
        $jumlahAnggota = $grup->divisi
            ? $grup->divisi->anggota->count()
            : $grup->event->keanggotaan()
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA)
                ->count();

        return [
            'id' => $grup->grup_chat_id,
            'nama' => $grup->nama_grup,
            'event' => [
                'id' => $grup->event->event_id,
                'nama' => $grup->event->nama_event,
            ],
            'divisi' => $grup->divisi?->nama_divisi,
            'anggota' => $jumlahAnggota,
            'pesan_terakhir' => $terakhir?->isi_pesan,
            'waktu_terakhir' => $terakhir?->waktu_kirim?->locale('id')->translatedFormat('d M, H:i'),
            'href' => route($user->role.'.chat.show', $grup->grup_chat_id, false),
        ];
    }
}
