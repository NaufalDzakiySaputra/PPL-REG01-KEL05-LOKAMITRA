<?php

namespace App\Events;

use App\Models\PesanChat;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PesanDikirim implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public PesanChat $pesan)
    {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('ruang.'.$this->pesan->grup_chat_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'pesan.dikirim';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'pesan' => [
                'id' => $this->pesan->pesan_chat_id,
                'isi_pesan' => $this->pesan->isi_pesan,
                'akun_id' => $this->pesan->pengirim_akun_id,
                'nama' => $this->pesan->pengirim->nama,
                'created_at' => $this->pesan->waktu_kirim->toDateTimeString(),
            ],
        ];
    }
}
