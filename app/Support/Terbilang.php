<?php

namespace App\Support;

class Terbilang
{
    /**
     * @var array<int, string>
     */
    private const SATUAN = [
        0 => '',
        1 => 'Satu',
        2 => 'Dua',
        3 => 'Tiga',
        4 => 'Empat',
        5 => 'Lima',
        6 => 'Enam',
        7 => 'Tujuh',
        8 => 'Delapan',
        9 => 'Sembilan',
        10 => 'Sepuluh',
        11 => 'Sebelas',
    ];

    /**
     * Ucapkan nominal rupiah dalam Bahasa Indonesia, mis. "Sembilan Juta ... Rupiah".
     */
    public static function toRupiah(float|int|string $amount): string
    {
        $number = (int) round((float) $amount);

        if ($number === 0) {
            return 'Nol Rupiah';
        }

        return self::title(self::spell($number)).' Rupiah';
    }

    /**
     * Ubah angka menjadi kata-kata Bahasa Indonesia.
     */
    public static function spell(int $number): string
    {
        if ($number < 0) {
            return 'minus '.self::spell(-$number);
        }

        if ($number < 12) {
            return self::SATUAN[$number];
        }

        if ($number < 20) {
            return self::spell($number - 10).' belas';
        }

        if ($number < 100) {
            return self::spell(intdiv($number, 10)).' puluh '.self::spell($number % 10);
        }

        if ($number < 200) {
            return 'seratus '.self::spell($number - 100);
        }

        if ($number < 1000) {
            return self::spell(intdiv($number, 100)).' ratus '.self::spell($number % 100);
        }

        if ($number < 2000) {
            return 'seribu '.self::spell($number - 1000);
        }

        if ($number < 1_000_000) {
            return self::spell(intdiv($number, 1000)).' ribu '.self::spell($number % 1000);
        }

        if ($number < 1_000_000_000) {
            return self::spell(intdiv($number, 1_000_000)).' juta '.self::spell($number % 1_000_000);
        }

        if ($number < 1_000_000_000_000) {
            return self::spell(intdiv($number, 1_000_000_000)).' miliar '.self::spell($number % 1_000_000_000);
        }

        return self::spell(intdiv($number, 1_000_000_000_000)).' triliun '.self::spell($number % 1_000_000_000_000);
    }

    private static function title(string $words): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $words) ?? $words);

        return mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');
    }
}
