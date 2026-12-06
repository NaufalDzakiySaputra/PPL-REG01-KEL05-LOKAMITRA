<?php

namespace App\Services;

use App\Http\Resources\JadwalRundownResource;
use App\Models\Event;
use App\Models\KeanggotaanEvent;
use App\Models\Tugas;
use App\Models\User;
use App\Support\FormatTanggal;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Data jadwal untuk peran mitra (Komunitas, Pemda, Vendor, Akademisi, Media).
 *
 * "Event yang diikuti" berarti event yang sudah dipublikasikan dan memiliki
 * keanggotaan berstatus diterima untuk akun tersebut. Jadwal terdiri dari
 * rundown event (dibuat EO) dan tenggat tugas milik akun itu sendiri.
 */
class JadwalEventService
{
    /**
     * @return Collection<int, Event>
     */
    public function eventDiikuti(User $user): Collection
    {
        return Event::query()
            ->where('status_event', Event::STATUS_DIPUBLIKASIKAN)
            ->whereHas('keanggotaan', fn ($query) => $query
                ->where('akun_id', $user->id)
                ->where('status_keanggotaan', KeanggotaanEvent::STATUS_DITERIMA))
            ->orderBy('tanggal_mulai')
            ->get();
    }

    // Event dipilih lewat ?event=ID dan harus termasuk event yang diikuti; tanpa
    // parameter dipakai event yang belum berakhir terdekat, atau yang terakhir.
    public function pilihEvent(Collection $daftar, Request $request): ?Event
    {
        if ($request->filled('event')) {
            $dipilih = $daftar->firstWhere('event_id', (int) $request->query('event'));

            abort_if($dipilih === null, 404);

            return $dipilih;
        }

        return $daftar->first(fn (Event $event) => $event->tanggal_selesai->gte(today()))
            ?? $daftar->last();
    }

    /**
     * Rundown event dan tenggat tugas milik akun, urut menurut waktu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function itemJadwal(Event $event, User $user, Request $request): array
    {
        $rundown = JadwalRundownResource::collection($event->timeline()->orderBy('waktu_mulai')->get())
            ->resolve($request);

        $rundown = array_map(fn (array $item) => $item + ['jenis' => 'rundown', 'status' => null], $rundown);

        $tenggat = $event->tugas()
            ->where('penerima_akun_id', $user->id)
            ->orderBy('tanggal_deadline')
            ->get()
            ->map(fn (Tugas $tugas) => [
                'id' => $tugas->tugas_id,
                'jenis' => 'tenggat',
                'judul' => $tugas->judul,
                'deskripsi' => $tugas->deskripsi,
                'mulai' => $tugas->tanggal_deadline->format('Y-m-d\TH:i'),
                'selesai' => null,
                'diperbarui' => null,
                'status' => $tugas->status_tugas,
            ])
            ->all();

        return array_merge($rundown, $tenggat);
    }

    public function periode(Event $event): string
    {
        $mulai = FormatTanggal::ringkas($event->tanggal_mulai);

        return $event->tanggal_selesai->isSameDay($event->tanggal_mulai)
            ? $mulai
            : $mulai.' - '.FormatTanggal::ringkas($event->tanggal_selesai);
    }
}
