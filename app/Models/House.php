<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class House extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'capacity' => 'integer'];
    }

    public function flockCycles(): HasMany
    {
        return $this->hasMany(FlockCycle::class);
    }

    public function activeCycles(): HasMany
    {
        return $this->flockCycles()->where('status', 'aktif');
    }
}
