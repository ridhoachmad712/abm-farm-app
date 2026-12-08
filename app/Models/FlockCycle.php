<?php

namespace App\Models;

use App\Enums\MovementType;
use App\Models\Concerns\Audited;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class FlockCycle extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'hatch_date' => 'date',
            'checkin_date' => 'date',
            'initial_population' => 'integer',
            'price_per_bird' => 'decimal:2',
        ];
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FlockMovement::class);
    }

    /** Populasi aktif sampai tanggal tertentu (default: hari ini), dihitung dari mutasi. */
    public function populationAt(?CarbonInterface $date = null): int
    {
        $date ??= Carbon::today();

        $total = 0;
        $rows = $this->movements()
            ->whereDate('movement_date', '<=', $date)
            ->selectRaw('type, SUM(quantity) as qty')
            ->groupBy('type')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $total += MovementType::from($row->type)->sign() * (int) $row->qty;
        }

        return $total;
    }

    public function currentPopulation(): int
    {
        return $this->populationAt();
    }

    public function ageInDays(?CarbonInterface $date = null): int
    {
        return (int) $this->hatch_date->diffInDays($date ?? Carbon::today());
    }

    public function ageInWeeks(?CarbonInterface $date = null): int
    {
        return intdiv($this->ageInDays($date), 7);
    }

    public function getLabelAttribute(): string
    {
        return "{$this->code} — {$this->house?->name}";
    }
}
