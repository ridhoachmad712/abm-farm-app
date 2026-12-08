<?php

namespace App\Support;

/**
 * Telur disimpan dalam butir. Tampilan memakai rak penuh plus sisa butir
 * (1 rak = config farm.eggs_per_tray), tanpa pembulatan yang menghilangkan stok.
 */
final class EggCount
{
    public static function perTray(): int
    {
        return max(1, (int) config('farm.eggs_per_tray'));
    }

    /** 1000 → "33 rak + 10 butir", 300 → "10 rak", 12 → "12 butir" */
    public static function format(int $eggs): string
    {
        $sign = $eggs < 0 ? '-' : '';
        $eggs = abs($eggs);
        $trays = intdiv($eggs, self::perTray());
        $rest = $eggs % self::perTray();

        $parts = [];
        if ($trays > 0) {
            $parts[] = number_format($trays, 0, ',', '.').' rak';
        }
        if ($rest > 0 || $trays === 0) {
            $parts[] = number_format($rest, 0, ',', '.').' butir';
        }

        return $sign.implode(' + ', $parts);
    }
}
