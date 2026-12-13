<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Events\PesanDikirim;
use App\Http\Controllers\Controller;
use App\Http\Resources\PesanChatResource;
use App\Models\GrupChat;
use App\Models\PesanChat;
use App\Services\ChatAksesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pesan group chat event/divisi (F-08 / PBI-049).
 *
 * Dipakai halaman chat untuk memuat pesan terbaru (polling ringan) dan
 * mengirim pesan baru. Kewenangan tetap diverifikasi ChatAksesService.
 */
class PesanChatController extends Controller
{
    public function __construct(
        private readonly ChatAksesService $akses
    ) {}

    /** Seluruh pesan pada ruang, urut lama ke baru. */
    public function index(Request $request, GrupChat $grup): JsonResponse
    {
        $this->akses->pastikanBolehMengakses($request->user(), $grup);

        $pesan = $grup->pesan()
            ->with('pengirim')
            ->oldest('waktu_kirim')
            ->get();

        return response()->json([
            'data' => PesanChatResource::collection($pesan),
        ]);
    }

    /** Peserta ruang mengirim pesan baru. */
    public function store(Request $request, GrupChat $grup): JsonResponse
    {
        $this->akses->pastikanBolehMenulis($request->user(), $grup);

        $data = $request->validate([
            'isi_pesan' => ['required', 'string', 'max:2000'],
        ]);

        $pesan = PesanChat::create([
            'grup_chat_id' => $grup->grup_chat_id,
            'pengirim_akun_id' => $request->user()->id,
            'isi_pesan' => $data['isi_pesan'],
            'waktu_kirim' => now(),
        ]);

        // Broadcast pesan ke semua anggota ruang (kecuali pengirim)
        broadcast(new PesanDikirim($pesan))->toOthers();

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => new PesanChatResource($pesan->load('pengirim')),
        ], 201);
    }
}
