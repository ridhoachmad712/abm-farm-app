<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EggProduction extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'status' => DocumentStatus::class,
            'population_snapshot' => 'integer',
            'grade_a' => 'integer',
            'grade_b' => 'integer',
            'grade_c' => 'integer',
            'cracked' => 'integer',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EggMovement::class);
    }

    public function isDraft(): bool
    {
        return $this->status === DocumentStatus::Draft;
    }

    public function quantityOf(EggGrade $grade): int
    {
        return (int) $this->{$grade->productionColumn()};
    }

    /** Semua telur yang dihasilkan hari itu, termasuk yang pecah. */
    public function total(): int
    {
        return $this->grade_a + $this->grade_b + $this->grade_c + $this->cracked;
    }

    /** Telur utuh yang layak jual (Grade A, B, C). */
    public function saleable(): int
    {
        return $this->grade_a + $this->grade_b + $this->grade_c;
    }
}
