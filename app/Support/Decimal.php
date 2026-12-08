<?php

namespace App\Support;

/**
 * Aritmetika desimal berbasis string (bcmath) agar tidak ada galat float
 * pada kuantitas kg dan nilai rupiah.
 */
final class Decimal
{
    private const WORK_SCALE = 8;

    public static function add(string|int|float $a, string|int|float $b, int $scale = self::WORK_SCALE): string
    {
        return bcadd(self::s($a), self::s($b), $scale);
    }

    public static function sub(string|int|float $a, string|int|float $b, int $scale = self::WORK_SCALE): string
    {
        return bcsub(self::s($a), self::s($b), $scale);
    }

    public static function mul(string|int|float $a, string|int|float $b, int $scale = self::WORK_SCALE): string
    {
        return bcmul(self::s($a), self::s($b), $scale);
    }

    public static function div(string|int|float $a, string|int|float $b, int $scale = self::WORK_SCALE): string
    {
        return bcdiv(self::s($a), self::s($b), $scale);
    }

    public static function cmp(string|int|float $a, string|int|float $b): int
    {
        return bccomp(self::s($a), self::s($b), self::WORK_SCALE);
    }

    public static function min(string $a, string $b): string
    {
        return self::cmp($a, $b) <= 0 ? $a : $b;
    }

    /** Pembulatan setengah ke atas (menjauhi nol). */
    public static function round(string|int|float $value, int $scale): string
    {
        $value = self::s($value);
        $half = '0.'.str_repeat('0', $scale).'5';
        $adjusted = str_starts_with($value, '-') ? bcsub($value, $half, $scale + 1) : bcadd($value, $half, $scale + 1);

        return bcadd($adjusted, '0', $scale);
    }

    public static function isPositive(string|int|float $value): bool
    {
        return self::cmp($value, '0') > 0;
    }

    private static function s(string|int|float $v): string
    {
        if (is_float($v)) {
            return number_format($v, self::WORK_SCALE, '.', '');
        }
        $v = trim((string) $v);

        return $v === '' ? '0' : $v;
    }
}
