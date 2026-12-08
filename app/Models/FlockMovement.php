<?php

namespace App\Models;

use App\Enums\MovementType;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlockMovement extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'type' => MovementType::class,
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    public function flockCycle(): BelongsTo
    {
        return $this->belongsTo(FlockCycle::class);
    }

    public function relatedFlockCycle(): BelongsTo
    {
        return $this->belongsTo(FlockCycle::class, 'related_flock_cycle_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
