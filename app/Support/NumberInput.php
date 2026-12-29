<?php

namespace App\Support;

class NumberInput
{
    /**
     * Normalisasi input angka format Indonesia (titik ribuan, koma desimal)
     * menjadi format numerik standar agar lolos validasi.
     */
    public static function normalize(mixed $value): mixed
    {
        if (is_int($value) || is_float($value) || ! is_string($value)) {
            return $value;
        }

        $text = trim($value);

        if ($text === '') {
            return '';
        }

        $text = preg_replace('/^rp\.?\s*/i', '', $text) ?? $text;
        $text = str_replace(' ', '', $text);

        if (str_contains($text, ',')) {
            $candidate = str_replace('.', '', $text);
            $candidate = str_replace(',', '.', $candidate);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $text) === 1) {
            $candidate = str_replace('.', '', $text);
        } else {
            $candidate = $text;
        }

        return is_numeric($candidate) ? $candidate : $value;
    }

    /**
     * Format angka dengan pemisah ribuan titik dan desimal koma.
     */
    public static function format(mixed $value, int $decimals = 2, bool $trimTrailingZeros = true): string
    {
        $number = is_numeric($value) ? (float) $value : 0.0;

        $formatted = number_format($number, $decimals, ',', '.');

        if ($trimTrailingZeros && $decimals > 0 && str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }

    /**
     * Format angka rupiah tanpa awalan "Rp", mis. 8.400.000.
     */
    public static function rupiah(mixed $value): string
    {
        return self::format($value, 2);
    }
}
