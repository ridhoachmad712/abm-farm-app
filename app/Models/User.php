<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->roles()->exists();
    }

    /** True bila pengguna punya salah satu peran yang diberikan. Owner selalu lolos. */
    public function hasAnyAppRole(Role ...$roles): bool
    {
        $names = array_map(fn (Role $r) => $r->value, [Role::Owner, ...$roles]);

        return $this->hasAnyRole($names);
    }

    /** Harga beli, nilai stok dan biaya hanya untuk Owner dan Supervisor. */
    public function canSeeCosts(): bool
    {
        return $this->hasAnyAppRole(Role::Supervisor);
    }
}
