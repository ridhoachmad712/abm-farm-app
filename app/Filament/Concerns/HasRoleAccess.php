<?php

namespace App\Filament\Concerns;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

/**
 * Hak akses resource berbasis peran. Diperiksa di server oleh Filament
 * (halaman & aksi), bukan sekadar menyembunyikan menu. Owner selalu boleh.
 *
 * Resource mendefinisikan:
 *   protected static function viewRoles(): array    // Role[] yang boleh melihat
 *   protected static function manageRoles(): array  // Role[] yang boleh membuat/mengubah
 */
trait HasRoleAccess
{
    protected static function viewRoles(): array
    {
        return [];
    }

    protected static function manageRoles(): array
    {
        return [];
    }

    protected static function userHas(array $roles): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyAppRole(...$roles);
    }

    public static function canViewAny(): bool
    {
        return static::userHas([...static::viewRoles(), ...static::manageRoles()]);
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return static::userHas(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        return static::userHas(static::manageRoles());
    }

    public static function canDelete(Model $record): bool
    {
        return false; // data master dinonaktifkan, bukan dihapus
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
