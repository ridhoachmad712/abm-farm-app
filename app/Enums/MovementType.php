<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MovementType: string implements HasColor, HasLabel
{
    case Masuk = 'masuk';
    case Mati = 'mati';
    case Afkir = 'afkir';
    case PindahMasuk = 'pindah_masuk';
    case PindahKeluar = 'pindah_keluar';
    case KeluarLain = 'keluar_lain';

    public function getLabel(): string
    {
        return match ($this) {
            self::Masuk => 'Ayam masuk',
            self::Mati => 'Kematian',
            self::Afkir => 'Afkir',
            self::PindahMasuk => 'Pindah masuk',
            self::PindahKeluar => 'Pindah keluar',
            self::KeluarLain => 'Keluar lainnya',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Masuk, self::PindahMasuk => 'success',
            self::Mati => 'danger',
            self::Afkir => 'warning',
            self::PindahKeluar, self::KeluarLain => 'gray',
        };
    }

    /** +1 menambah populasi, -1 mengurangi. */
    public function sign(): int
    {
        return match ($this) {
            self::Masuk, self::PindahMasuk => 1,
            default => -1,
        };
    }

    /** Jenis yang boleh diinput manual (masuk dibuat saat check-in, pindah lewat aksi transfer). */
    public static function manualOptions(): array
    {
        return [
            self::Mati->value => self::Mati->getLabel(),
            self::Afkir->value => self::Afkir->getLabel(),
            self::KeluarLain->value => self::KeluarLain->getLabel(),
        ];
    }
}
