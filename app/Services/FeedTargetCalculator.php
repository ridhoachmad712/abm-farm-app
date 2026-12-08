<?php

namespace App\Services;

use App\Models\FeedFormulation;
use App\Models\FlockCycle;
use App\Models\House;
use App\Support\Decimal;
use Illuminate\Support\Carbon;

/**
 * Target kebutuhan pakan:
 *   total kg  = populasi aktif × gram/ekor/hari ÷ 1.000
 *   per bahan = total kg × persen bahan ÷ 100
 */
class FeedTargetCalculator
{
    public function populationForHouse(House $house, Carbon $date): int
    {
        return $house->activeCycles()->get()->sum(fn (FlockCycle $c) => $c->populationAt($date));
    }

    /** @return array{population:int,total_kg:string,lines:array<int,array{feed_item_id:int,target_quantity:string}>} */
    public function calculate(int $population, FeedFormulation $formulation): array
    {
        $totalKg = Decimal::div(Decimal::mul($population, $formulation->grams_per_bird), '1000', 3);
        $lines = [];
        foreach ($formulation->lines()->orderBy('id')->get() as $line) {
            $lines[] = [
                'feed_item_id' => $line->feed_item_id,
                'target_quantity' => Decimal::round(Decimal::div(Decimal::mul($totalKg, $line->percentage), '100'), 3),
            ];
        }

        return ['population' => $population, 'total_kg' => $totalKg, 'lines' => $lines];
    }

    /** Formulasi aktif yang cocok dengan umur (minggu) pada tanggal tertentu. */
    public function suggestFormulation(int $ageWeeks, Carbon $date): ?FeedFormulation
    {
        return FeedFormulation::query()
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('min_age_weeks')->orWhere('min_age_weeks', '<=', $ageWeeks))
            ->where(fn ($q) => $q->whereNull('max_age_weeks')->orWhere('max_age_weeks', '>=', $ageWeeks))
            ->orderByDesc('effective_date')
            ->orderByDesc('version')
            ->first();
    }
}
