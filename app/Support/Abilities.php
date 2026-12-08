<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Peta hak akses aplikasi. Owner selalu diizinkan (lihat User::hasAnyAppRole).
 * Setiap kemampuan didaftarkan sebagai Gate dan dibagikan ke antarmuka.
 */
final class Abilities
{
    /** @return array<string, array<int, Role>> */
    public static function map(): array
    {
        return [
            'lihat-populasi' => [Role::Supervisor, Role::PetugasKandang],
            'kelola-siklus' => [Role::Supervisor],
            'catat-mutasi' => [Role::Supervisor, Role::PetugasKandang],
            'tutup-siklus' => [],

            'lihat-penerimaan' => [Role::Supervisor, Role::PetugasGudang],
            'kelola-penerimaan' => [Role::PetugasGudang],
            'batal-penerimaan-diposting' => [],

            'lihat-pemakaian' => [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang],
            'kelola-pemakaian' => [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang],
            'posting-pemakaian' => [Role::Supervisor, Role::PetugasGudang],
            'batal-pemakaian-diposting' => [Role::Supervisor],

            'lihat-stok' => [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang],
            'lihat-biaya' => [Role::Supervisor],

            'lihat-produksi-telur' => [Role::Supervisor, Role::PetugasKandang, Role::PetugasPenjualan],
            'kelola-produksi-telur' => [Role::Supervisor, Role::PetugasKandang],
            'posting-produksi-telur' => [Role::Supervisor],
            'batal-produksi-telur-diposting' => [Role::Supervisor],
            'lihat-stok-telur' => [Role::Supervisor, Role::PetugasKandang, Role::PetugasGudang, Role::PetugasPenjualan],
            'catat-stok-telur' => [Role::Supervisor, Role::PetugasGudang],

            'lihat-penjualan' => [Role::Supervisor, Role::PetugasPenjualan, Role::StafKeuangan],
            'kelola-penjualan' => [Role::Supervisor, Role::PetugasPenjualan],
            'batal-penjualan-diposting' => [Role::Supervisor],
            'catat-pembayaran' => [Role::PetugasPenjualan, Role::StafKeuangan],
            'lihat-pelanggan' => [Role::Supervisor, Role::PetugasPenjualan, Role::StafKeuangan],
            'kelola-pelanggan' => [Role::Supervisor, Role::PetugasPenjualan],
            'lihat-harga-telur' => [Role::Supervisor, Role::PetugasPenjualan, Role::StafKeuangan],
            'kelola-harga-telur' => [],

            'lihat-master' => [Role::Supervisor, Role::PetugasGudang, Role::PetugasKandang],
            'kelola-master' => [],
            'kelola-vendor' => [Role::PetugasGudang],
            'kelola-pengguna' => [],
        ];
    }

    public static function register(): void
    {
        foreach (self::map() as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->hasAnyAppRole(...$roles));
        }
    }

    /** @return array<string, bool> */
    public static function forUser(?User $user): array
    {
        $out = [];
        foreach (array_keys(self::map()) as $ability) {
            $out[$ability] = $user !== null && Gate::forUser($user)->allows($ability);
        }

        return $out;
    }
}
