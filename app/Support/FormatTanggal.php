<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Format tanggal bahasa Indonesia untuk tampilan dashboard.
 * Semua method memakai copy() supaya objek tanggal milik model tidak berubah.
 */
class FormatTanggal
{
    // Nilai atribut tanggal model bisa berupa objek tanggal atau string mentah.
    public static function tanggal(mixed $nilai): ?string
    {
        return self::parse($nilai)?->toDateString();
    }

    // Format ISO-8601 untuk kebutuhan API/Inertia.
    public static function iso(mixed $nilai): ?string
    {
        return self::parse($nilai)?->toIso8601String();
    }

    private static function parse(mixed $nilai): ?Carbon
    {
        if ($nilai instanceof DateTimeInterface) {
            return Carbon::instance($nilai);
        }

        if (is_string($nilai) && trim($nilai) !== '') {
            return Carbon::parse($nilai);
        }

        return null;
    }

    // Contoh: ['hari' => '05', 'bulan' => 'NOV'] untuk lencana tanggal.
    public static function lencana(CarbonInterface $tanggal): array
    {
        $t = $tanggal->copy()->locale('id');

        return [
            'hari' => $t->format('d'),
            'bulan' => mb_strtoupper($t->translatedFormat('M')),
        ];
    }

    // Contoh: "Sabtu, 28 November 2026".
    public static function panjang(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('l, d F Y');
    }

    // Contoh: "28 Nov 2026".
    public static function ringkas(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('d M Y');
    }

    // Contoh: "23 Okt, 09:12".
    public static function denganJam(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('d M, H:i');
    }

    // Contoh: "2 hari yang lalu".
    public static function relatif(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->diffForHumans();
    }
}
