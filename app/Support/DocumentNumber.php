<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Nomor dokumen berurutan per hari, mis. PNR-20261208-0001. */
final class DocumentNumber
{
    public static function next(string $prefix, string $table, CarbonInterface $date, string $column = 'number'): string
    {
        $base = $prefix.'-'.$date->format('Ymd').'-';
        $last = DB::table($table)->where($column, 'like', $base.'%')->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
