<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'quantity_in' => 'decimal:3',
            'quantity_remaining' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function feedItem(): BelongsTo
    {
        return $this->belongsTo(FeedItem::class);
    }

    public function receiptLine(): BelongsTo
    {
        return $this->belongsTo(FeedReceiptLine::class, 'feed_receipt_line_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeedUsageAllocation::class);
    }
}
