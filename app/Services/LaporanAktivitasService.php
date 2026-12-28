<?php

namespace App\Services;

use App\Models\Event;
use App\Models\LaporanEvaluasi;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Agregasi laporan aktivitas keseluruhan platform untuk Pengelola Platform
 * (Admin) pada F-13 / PBI-080.
 *
 * Menggabungkan data event, laporan evaluasi event (PBI-078), riwayat
 * aktivitas, dan akun pengguna. Mendukung filter rentang waktu, jenis
 * aktivitas, event, dan status event serta pengurutan.
 */
class LaporanAktivitasService
{
    public const JENIS_LAPORAN_EVALUASI = 'laporan_evaluasi';

    // Nilai yang diizinkan untuk parameter urutan dan arah.
    public const URUTAN = ['waktu', 'event', 'jenis', 'pelaku'];

    public const ARAH = ['asc', 'desc'];

    // Status event yang dikenal sistem.
    public const STATUS_EVENT = [
        Event::STATUS_DRAFT,
        Event::STATUS_MENUNGGU_VERIFIKASI,
        Event::STATUS_DIPUBLIKASIKAN,
        Event::STATUS_DITUTUP,
        Event::STATUS_DIARSIPKAN,
    ];

    /**
     * Susun seluruh bagian laporan sesuai filter yang sudah divalidasi.
     *
     * @param  array{dari?:string|null,sampai?:string|null,jenis?:string|null,event_id?:int|null,status_event?:string|null,urutan?:string|null,arah?:string|null,page?:int|null,per_page?:int|null}  $filter
     */
    public function laporan(array $filter): array
    {
        $filter = $this->normalisasiFilter($filter);

        return [
            'filter' => [
                'dari' => $filter['dari'],
                'sampai' => $filter['sampai'],
                'jenis' => $filter['jenis'],
                'event_id' => $filter['event_id'],
                'status_event' => $filter['status_event'],
                'urutan' => $filter['urutan'],
                'arah' => $filter['arah'],
            ],
            'ringkasan' => $this->ringkasan($filter),
            'per_status_event' => $this->perStatusEvent($filter),
            'per_jenis_aktivitas' => $this->perJenisAktivitas($filter),
            'laporan_evaluasi' => $this->laporanEvaluasi($filter),
            'aktivitas' => $this->aktivitas($filter),
        ];
    }

    /**
     * Ringkasan agregat seluruh event dan aktivitas platform.
     */
    public function ringkasan(array $filter): array
    {
        $event = $this->queryEvent($filter);
        $laporan = $this->queryLaporanEvaluasi($filter);
        $aktivitas = $this->queryAktivitas($filter);

        $totalEvent = (clone $event)->count();
        $totalLaporan = (clone $laporan)->count();
        $eventDenganLaporan = (clone $laporan)->distinct('event_id')->count('event_id');
        $totalAktivitas = (clone $aktivitas)->count();
        $aktivitasTerakhir = (clone $aktivitas)->max('waktu_aktivitas');

        return [
            'total_event' => $totalEvent,
            'total_laporan_evaluasi' => $totalLaporan,
            'event_dengan_laporan' => $eventDenganLaporan,
            'event_tanpa_laporan' => max(0, $totalEvent - $eventDenganLaporan),
            'persentase_laporan' => $totalEvent > 0
                ? round($eventDenganLaporan / $totalEvent * 100, 1)
                : 0,
            'total_aktivitas' => $totalAktivitas,
            'total_akun' => User::query()->count(),
            'total_eo' => User::query()->where('role', User::ROLE_EO)->count(),
            'aktivitas_terakhir' => $aktivitasTerakhir
                ? Carbon::parse($aktivitasTerakhir)->toIso8601String()
                : null,
        ];
    }

    /**
     * Jumlah event per status sesuai filter event.
     */
    public function perStatusEvent(array $filter): array
    {
        $jumlah = $this->queryEvent($filter)
            ->selectRaw('status_event, count(*) as jumlah')
            ->groupBy('status_event')
            ->pluck('jumlah', 'status_event');

        return collect(self::STATUS_EVENT)
            ->map(fn (string $status) => [
                'status' => $status,
                'label' => $this->labelStatus($status),
                'jumlah' => (int) ($jumlah[$status] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Jumlah aktivitas per jenis (di luar jenis laporan evaluasi yang
     * dihitung terpisah dari tabel laporan_evaluasi).
     */
    public function perJenisAktivitas(array $filter): array
    {
        $aktivitas = $this->queryAktivitas($filter)
            ->selectRaw('jenis_aktivitas, count(*) as jumlah')
            ->groupBy('jenis_aktivitas')
            ->orderByDesc('jumlah')
            ->pluck('jumlah', 'jenis_aktivitas')
            ->map(fn ($jumlah) => (int) $jumlah)
            ->all();

        $hasil = collect($aktivitas)->map(fn (int $jumlah, string $jenis) => [
            'jenis' => $jenis,
            'label' => str_replace('_', ' ', $jenis),
            'jumlah' => $jumlah,
        ])->values();

        // Laporan evaluasi yang tersimpan dihitung sebagai jenis aktivitas tersendiri.
        if ($filter['jenis'] === null || $filter['jenis'] === self::JENIS_LAPORAN_EVALUASI) {
            $jumlahLaporan = (int) $this->queryLaporanEvaluasi($filter)->count();

            if ($jumlahLaporan > 0) {
                $hasil->prepend([
                    'jenis' => self::JENIS_LAPORAN_EVALUASI,
                    'label' => 'laporan evaluasi',
                    'jumlah' => $jumlahLaporan,
                ]);
            }
        }

        return $hasil->values()->all();
    }

    /**
     * Daftar laporan evaluasi event yang sudah tersimpan (dengan paginasi).
     */
    public function laporanEvaluasi(array $filter): array
    {
        $paginator = $this->queryLaporanEvaluasi($filter)
            ->with(['event:event_id,nama_event,status_event', 'eo:eo_id,nama_eo_organisasi'])
            ->orderByDesc('tanggal_disimpan')
            ->orderByDesc('laporan_evaluasi_id')
            ->paginate($filter['per_page'], ['*'], 'laporan_page')
            ->withQueryString();

        return [
            'data' => collect($paginator->items())->map(fn (LaporanEvaluasi $l) => [
                'id' => $l->laporan_evaluasi_id,
                'event_id' => $l->event_id,
                'event' => $l->event?->nama_event,
                'status_event' => $l->event?->status_event,
                'eo' => $l->eo?->nama_eo_organisasi,
                'ringkasan' => $l->ringkasan,
                'tanggal_disimpan' => $l->tanggal_disimpan?->toIso8601String(),
            ])->all(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ];
    }

    /**
     * Daftar riwayat aktivitas (dengan paginasi) sesuai filter dan urutan.
     */
    public function aktivitas(array $filter): array
    {
        $query = $this->queryAktivitas($filter)
            ->with(['akun:id,name,role', 'event:event_id,nama_event,status_event']);

        $this->urutkanAktivitas($query, $filter['urutan'], $filter['arah']);

        $paginator = $query
            ->paginate($filter['per_page'], ['*'], 'page')
            ->withQueryString();

        return [
            'data' => collect($paginator->items())->map(fn (RiwayatAktivitas $r) => [
                'id' => $r->riwayat_id,
                'jenis' => $r->jenis_aktivitas,
                'deskripsi' => $r->deskripsi,
                'pelaku' => $r->akun?->name,
                'peran' => $r->akun?->role,
                'event_id' => $r->event_id,
                'event' => $r->event?->nama_event,
                'status_event' => $r->event?->status_event,
                'waktu' => $r->waktu_aktivitas?->toIso8601String(),
            ])->all(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ];
    }

    /**
     * Daftar seluruh jenis aktivitas yang pernah tercatat (termasuk
     * jenis turunan laporan evaluasi) untuk pilihan filter.
     */
    public function daftarJenis(): array
    {
        $jenis = RiwayatAktivitas::query()
            ->distinct()
            ->orderBy('jenis_aktivitas')
            ->pluck('jenis_aktivitas')
            ->all();

        if (LaporanEvaluasi::query()->exists()) {
            $jenis[] = self::JENIS_LAPORAN_EVALUASI;
        }

        return array_values(array_unique($jenis));
    }

    /**
     * Filter yang dipakai di halaman (dari query string).
     */
    public function normalisasiFilter(array $filter): array
    {
        $urutan = $filter['urutan'] ?? 'waktu';
        $arah = $filter['arah'] ?? 'desc';

        return [
            'dari' => $filter['dari'] ?? null,
            'sampai' => $filter['sampai'] ?? null,
            'jenis' => $filter['jenis'] ?? null,
            'event_id' => isset($filter['event_id']) ? (int) $filter['event_id'] : null,
            'status_event' => $filter['status_event'] ?? null,
            'urutan' => in_array($urutan, self::URUTAN, true) ? $urutan : 'waktu',
            'arah' => in_array($arah, self::ARAH, true) ? $arah : 'desc',
            'per_page' => max(1, min(100, (int) ($filter['per_page'] ?? 10))),
        ];
    }

    private function queryEvent(array $filter): Builder
    {
        $query = Event::query();

        if ($filter['event_id'] !== null) {
            $query->where('event_id', $filter['event_id']);
        }

        if ($filter['status_event'] !== null) {
            $query->where('status_event', $filter['status_event']);
        }

        // Rentang waktu event berdasarkan tanggal mulai event.
        if ($filter['dari'] !== null) {
            $query->whereDate('tanggal_mulai', '>=', $filter['dari']);
        }

        if ($filter['sampai'] !== null) {
            $query->whereDate('tanggal_mulai', '<=', $filter['sampai']);
        }

        return $query;
    }

    private function queryLaporanEvaluasi(array $filter): Builder
    {
        $query = LaporanEvaluasi::query();

        if ($filter['event_id'] !== null) {
            $query->where('event_id', $filter['event_id']);
        }

        if ($filter['status_event'] !== null) {
            $query->whereHas('event', fn (Builder $event) => $event
                ->where('status_event', $filter['status_event']));
        }

        if ($filter['dari'] !== null) {
            $query->whereDate('tanggal_disimpan', '>=', $filter['dari']);
        }

        if ($filter['sampai'] !== null) {
            $query->whereDate('tanggal_disimpan', '<=', $filter['sampai']);
        }

        // Bila filter jenis dipilih selain laporan_evaluasi, laporan evaluasi
        // tidak masuk ke daftar.
        if ($filter['jenis'] !== null && $filter['jenis'] !== self::JENIS_LAPORAN_EVALUASI) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function queryAktivitas(array $filter): Builder
    {
        $query = RiwayatAktivitas::query();

        if ($filter['jenis'] !== null) {
            if ($filter['jenis'] === self::JENIS_LAPORAN_EVALUASI) {
                // Laporan evaluasi tidak tercatat di riwayat_aktivitas.
                $query->whereRaw('1 = 0');
            } else {
                $query->where('jenis_aktivitas', $filter['jenis']);
            }
        }

        if ($filter['event_id'] !== null) {
            $query->where('event_id', $filter['event_id']);
        }

        if ($filter['status_event'] !== null) {
            $query->whereHas('event', fn (Builder $event) => $event
                ->where('status_event', $filter['status_event']));
        }

        if ($filter['dari'] !== null) {
            $query->whereDate('waktu_aktivitas', '>=', $filter['dari']);
        }

        if ($filter['sampai'] !== null) {
            $query->whereDate('waktu_aktivitas', '<=', $filter['sampai']);
        }

        return $query;
    }

    private function urutkanAktivitas(Builder $query, string $urutan, string $arah): void
    {
        match ($urutan) {
            'event' => $query
                ->orderBy(
                    Event::query()->select('nama_event')
                        ->whereColumn('event.event_id', 'riwayat_aktivitas.event_id'),
                    $arah
                )
                ->orderBy('waktu_aktivitas', $arah),
            'jenis' => $query
                ->orderBy('jenis_aktivitas', $arah)
                ->orderBy('waktu_aktivitas', $arah),
            'pelaku' => $query
                ->orderBy(
                    User::query()->select('name')
                        ->whereColumn('users.id', 'riwayat_aktivitas.akun_id'),
                    $arah
                )
                ->orderBy('waktu_aktivitas', $arah),
            default => $query
                ->orderBy('waktu_aktivitas', $arah)
                ->orderBy('riwayat_id', $arah),
        };

        $query->orderBy('riwayat_id', $arah);
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            Event::STATUS_DRAFT => 'Draft',
            Event::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu verifikasi Admin',
            Event::STATUS_DIPUBLIKASIKAN => 'Terverifikasi Admin',
            Event::STATUS_DITUTUP => 'Ditutup',
            Event::STATUS_DIARSIPKAN => 'Diarsipkan',
            default => $status,
        };
    }
}
