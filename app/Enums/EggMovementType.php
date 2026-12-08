<?php

namespace App\Enums;

enum EggMovementType: string
{
    case Produksi = 'produksi';
    case BatalProduksi = 'batal_produksi';
    case PemakaianInternal = 'pemakaian_internal';
    case Rusak = 'rusak';
    case PenyesuaianTambah = 'penyesuaian_tambah';
    case PenyesuaianKurang = 'penyesuaian_kurang';
    case Penjualan = 'penjualan';
    case BatalPenjualan = 'batal_penjualan';

    public function label(): string
    {
        return match ($this) {
            self::Produksi => 'Produksi',
            self::BatalProduksi => 'Batal produksi',
            self::PemakaianInternal => 'Pemakaian internal',
            self::Rusak => 'Rusak/dibuang',
            self::PenyesuaianTambah => 'Penyesuaian (tambah)',
            self::PenyesuaianKurang => 'Penyesuaian (kurang)',
            self::Penjualan => 'Penjualan',
            self::BatalPenjualan => 'Batal penjualan',
        };
    }

    /** Jenis yang boleh dicatat manual dari halaman stok telur. */
    public function isManual(): bool
    {
        return in_array($this, [self::PemakaianInternal, self::Rusak, self::PenyesuaianTambah, self::PenyesuaianKurang], true);
    }

    public function isIncrease(): bool
    {
        return in_array($this, [self::Produksi, self::PenyesuaianTambah, self::BatalPenjualan], true);
    }

    /** @return array<int, array{value:string,label:string}> */
    public static function manualOptions(): array
    {
        $cases = array_filter(self::cases(), fn (self $t): bool => $t->isManual());

        return array_values(array_map(fn (self $t): array => ['value' => $t->value, 'label' => $t->label()], $cases));
    }
}
