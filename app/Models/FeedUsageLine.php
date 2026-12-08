<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedUsageLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'target_quantity' => 'decimal:3',
            'actual_quantity' => 'decimal:3',
            'total_cost' => 'decimal:2',
        ];
    }

    public function usage(): BelongsTo
    {
        return $this->belongsTo(FeedUsage::class, 'feed_usage_id');
    }

    public function feedItem(): BelongsTo
    {
        return $this->belongsTo(FeedItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeedUsageAllocation::class);
    }

    /** Selisih aktual terhadap target dalam persen; null bila tidak ada target. */
    public function variancePercent(): ?float
    {
        if (! $this->target_quantity || (float) $this->target_quantity == 0.0) {
            return null;
        }

        return round(((float) $this->actual_quantity - (float) $this->target_quantity) / (float) $this->target_quantity * 100, 2);
    }
}
