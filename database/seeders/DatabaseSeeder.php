<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun lokal untuk pengembangan. Kata sandi diambil dari SEED_PASSWORD
     * (default "password"). JANGAN dipakai di server produksi.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web');
        }

        $password = env('SEED_PASSWORD', 'password');
        $accounts = [
            ['Owner ABM', 'owner@abmfarm.test', Role::Owner],
            ['Supervisor Kandang', 'supervisor@abmfarm.test', Role::Supervisor],
            ['Petugas Kandang 1', 'kandang@abmfarm.test', Role::PetugasKandang],
            ['Petugas Gudang', 'gudang@abmfarm.test', Role::PetugasGudang],
            ['Petugas Penjualan', 'penjualan@abmfarm.test', Role::PetugasPenjualan],
            ['Staf Keuangan', 'keuangan@abmfarm.test', Role::StafKeuangan],
        ];
        foreach ($accounts as [$name, $email, $role]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'is_active' => true]);
            $user->syncRoles([$role->value]);
        }

        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
