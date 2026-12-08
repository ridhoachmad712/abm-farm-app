<?php

namespace App\Filament\Support;

/** Format angka Indonesia: 1.234,5 dan Rp1.234.567. */
final class Fmt
{
    public static function qty(string|int|float|null $v, int $dec = 3): string
    {
        $s = number_format((float) $v, $dec, ',', '.');

        return $dec > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    public static function rp(string|int|float|null $v, int $dec = 0): string
    {
        return 'Rp'.number_format((float) $v, $dec, ',', '.');
    }
}
