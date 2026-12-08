<?php

namespace Database\Seeders;

use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Models\EggProduction;
use App\Models\House;
use App\Models\User;
use App\Services\EggInventoryService;
use App\Services\FeedTargetCalculator;
use App\Support\DocumentNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data simulasi produksi telur Kandang 1, 1 s.d. 8 Desember 2026 (BUKAN data aktual).
 * Laporan tanggal 8 dibiarkan Draft agar alur posting bisa dicoba.
 */
class EggDemoSeeder extends Seeder
{
    public function run(): void
    {
        $house = House::where('code', 'K1')->first();
        if (! $house || EggProduction::exists()) {
            return;
        }

        $inventory = app(EggInventoryService::class);
        $calculator = app(FeedTargetCalculator::class);
        $kandang = User::where('email', 'kandang@abmfarm.test')->first();
        $supervisor = User::where('email', 'supervisor@abmfarm.test')->first() ?? User::where('email', 'owner@abmfarm.test')->first();

        for ($d = Carbon::parse('2026-12-01'); $d->lte(Carbon::parse('2026-12-08')); $d->addDay()) {
            $population = $calculator->populationForHouse($house, $d);
            $total = (int) round($population * (0.86 + (($d->day % 4) - 1.5) / 100)); // sekitar 86% hen-day
            $cracked = 20 + ($d->day % 3) * 6;
            $gradeC = (int) round($total * 0.06);
            $gradeB = (int) round($total * 0.22);

            $production = EggProduction::create([
                'number' => DocumentNumber::next('PRT', 'egg_productions', $d),
                'production_date' => $d->copy(),
                'house_id' => $house->id,
                'population_snapshot' => $population,
                'grade_a' => $total - $gradeB - $gradeC - $cracked,
                'grade_b' => $gradeB,
                'grade_c' => $gradeC,
                'cracked' => $cracked,
                'created_by' => $kandang?->id,
            ]);

            if ($d->lt(Carbon::parse('2026-12-08'))) {
                $inventory->postProduction($production, $supervisor);
            }
        }

        $inventory->record(EggGrade::Pecah, EggMovementType::Rusak, 120, '2026-12-05', 'Telur pecah dibuang', $supervisor);
        $inventory->record(EggGrade::B, EggMovementType::PemakaianInternal, 30, '2026-12-06', 'Konsumsi karyawan', $supervisor);
    }
}
