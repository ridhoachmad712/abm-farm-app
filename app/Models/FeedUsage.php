<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedUsage extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'status' => DocumentStatus::class,
            'total_cost' => 'decimal:2',
            'population_snapshot' => 'integer',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FeedUsageLine::class);
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(FeedFormulation::class, 'feed_formulation_id');
    }

    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::Draft;
    }
}
