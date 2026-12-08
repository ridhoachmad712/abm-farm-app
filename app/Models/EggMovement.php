<?php

namespace App\Models;

use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EggMovement extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'grade' => EggGrade::class,
            'type' => EggMovementType::class,
            'quantity' => 'integer',
        ];
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(EggProduction::class, 'egg_production_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(EggSale::class, 'egg_sale_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
