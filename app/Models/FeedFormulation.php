<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedFormulation extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'grams_per_bird' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FeedFormulationLine::class);
    }

    public function totalPercentage(): string
    {
        return number_format((float) $this->lines()->sum('percentage'), 3, '.', '');
    }
}
