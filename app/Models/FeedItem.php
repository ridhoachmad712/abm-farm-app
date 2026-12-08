<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedItem extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'min_stock' => 'decimal:3',
            'safety_stock' => 'decimal:3',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function openBatches(): HasMany
    {
        return $this->batches()->where('status', 'aktif')->where('quantity_remaining', '>', 0);
    }

    public function stockQuantity(): string
    {
        return (string) ($this->openBatches()->sum('quantity_remaining') ?: '0');
    }
}
