<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Supervisor = 'supervisor';
    case PetugasKandang = 'petugas_kandang';
    case PetugasGudang = 'petugas_gudang';
    case PetugasPenjualan = 'petugas_penjualan';
    case StafKeuangan = 'staf_keuangan';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner / Administrator',
            self::Supervisor => 'Manajer / Supervisor',
            self::PetugasKandang => 'Petugas Kandang',
            self::PetugasGudang => 'Petugas Gudang',
            self::PetugasPenjualan => 'Petugas Penjualan',
            self::StafKeuangan => 'Staf Keuangan',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
