<?php

namespace App\Models;

use App\Enums\EggGrade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EggSaleLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'grade' => EggGrade::class,
            'quantity' => 'integer',
            'price_per_tray' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(EggSale::class, 'egg_sale_id');
    }
}
