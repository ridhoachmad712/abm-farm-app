<?php

namespace App\Enums;

enum MovementType: string
{
    case Masuk = 'masuk';
    case Mati = 'mati';
    case Afkir = 'afkir';
    case PindahMasuk = 'pindah_masuk';
    case PindahKeluar = 'pindah_keluar';
    case KeluarLain = 'keluar_lain';

    public function label(): string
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

    public function color(): string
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
            self::Mati->value => self::Mati->label(),
            self::Afkir->value => self::Afkir->label(),
            self::KeluarLain->value => self::KeluarLain->label(),
        ];
    }
}
