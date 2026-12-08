<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Audited;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EggSale extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'due_date' => 'date',
            'status' => DocumentStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'initial_payment' => 'decimal:2',
            'initial_payment_method' => PaymentMethod::class,
            'delivered_at' => 'datetime',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(EggSaleLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(EggSalePayment::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EggMovement::class);
    }

    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::Draft;
    }

    /** Sisa tagihan (piutang) dalam rupiah. */
    public function balance(): string
    {
        return Decimal::sub($this->total, $this->amount_paid, 2);
    }

    /** lunas | sebagian | belum, hanya bermakna untuk penjualan yang sudah diposting. */
    public function paymentStatus(): string
    {
        if (! Decimal::isPositive($this->balance())) {
            return 'lunas';
        }

        return Decimal::isPositive($this->amount_paid) ? 'sebagian' : 'belum';
    }

    public function isOverdue(): bool
    {
        return $this->status === DocumentStatus::Posted
            && Decimal::isPositive($this->balance())
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }
}
