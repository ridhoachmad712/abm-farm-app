<?php

namespace Database\Seeders;

use App\Enums\MovementType;
use App\Models\FeedFormulation;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\House;
use App\Models\User;
use App\Models\Vendor;
use App\Services\FeedInventoryService;
use App\Services\FeedTargetCalculator;
use App\Services\PopulationService;
use App\Support\DocumentNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data simulasi dari dokumen acuan (BUKAN data aktual peternakan):
 * 3.000 ekor, 110 g/ekor/hari, formulasi contoh, pembelian 21 & 29 (dipakai November).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (House::exists()) {
            return;
        }
        $owner = User::where('email', 'owner@abmfarm.test')->first();
        $gudang = User::where('email', 'gudang@abmfarm.test')->first();
        $pop = app(PopulationService::class);
        $inv = app(FeedInventoryService::class);

        $k1 = House::create(['code' => 'K1', 'name' => 'Kandang 1', 'capacity' => 3500]);
        House::create(['code' => 'K2', 'name' => 'Kandang 2', 'capacity' => 3500]);
        $vendorPakan = Vendor::create(['name' => 'UD Sumber Pakan', 'phone' => '0411-000000']);
        $vendorAyam = Vendor::create(['name' => 'PT Pullet Sulawesi']);

        $items = [];
        foreach ([
            ['Jagung', 'Bahan baku', 1000], ['Dedak', 'Bahan baku', 500],
            ['Konsentrat', 'Konsentrat', 500], ['Premix', 'Premix', 10],
        ] as [$name, $cat, $min]) {
            $items[$name] = FeedItem::create(['name' => $name, 'category' => $cat, 'unit' => 'kg', 'min_stock' => $min]);
        }

        $layer = FeedFormulation::create([
            'name' => 'Layer contoh', 'phase' => 'Layer', 'min_age_weeks' => 18, 'max_age_weeks' => 90,
            'grams_per_bird' => 110, 'effective_date' => '2026-01-01',
            'notes' => 'Contoh simulasi dari dokumen acuan; bukan rekomendasi nutrisi.',
        ]);
        foreach (['Jagung' => 50, 'Dedak' => 19.2, 'Konsentrat' => 30, 'Premix' => 0.8] as $name => $pct) {
            $layer->lines()->create(['feed_item_id' => $items[$name]->id, 'percentage' => $pct]);
        }

        $cycle = $pop->checkIn([
            'code' => 'SKL-2026-01', 'house_id' => $k1->id, 'vendor_id' => $vendorAyam->id, 'strain' => 'Isa Brown',
            'hatch_date' => '2026-05-11', 'checkin_date' => '2026-09-01', 'initial_population' => 3000, 'price_per_bird' => 85000,
        ], $owner);

        // Pembelian sesuai contoh dokumen (tanggal 21 & 29 November 2026).
        foreach ([
            '2026-11-21' => [['Jagung', 3000, 6000], ['Dedak', 2000, 3200], ['Konsentrat', 1500, 8900], ['Premix', 50, 25000]],
            '2026-11-29' => [['Jagung', 1000, 6800], ['Dedak', 2000, 4500], ['Konsentrat', 2500, 9000]],
        ] as $date => $lines) {
            $receipt = FeedReceipt::create([
                'number' => DocumentNumber::next('PNR', 'feed_receipts', Carbon::parse($date)),
                'receipt_date' => $date, 'vendor_id' => $vendorPakan->id, 'created_by' => $gudang?->id,
            ]);
            foreach ($lines as [$name, $qty, $price]) {
                $receipt->lines()->create(['feed_item_id' => $items[$name]->id, 'quantity' => $qty, 'unit_price' => $price]);
            }
            $inv->postReceipt($receipt, $gudang);
        }

        // Pemakaian harian 1–7 Desember (diposting) + draft hari ini; beberapa kematian.
        $calc = app(FeedTargetCalculator::class);
        $deaths = ['2026-12-02' => 3, '2026-12-04' => 2, '2026-12-06' => 4];
        for ($d = Carbon::parse('2026-12-01'); $d->lte(Carbon::parse('2026-12-08')); $d->addDay()) {
            if (isset($deaths[$d->toDateString()])) {
                $pop->recordReduction($cycle, MovementType::Mati, $deaths[$d->toDateString()], $d->copy(), ['cause' => 'Belum diketahui'], $owner);
            }
            $population = $calc->populationForHouse($k1, $d);
            $target = $calc->calculate($population, $layer);
            $usage = FeedUsage::create([
                'number' => DocumentNumber::next('PMK', 'feed_usages', $d),
                'usage_date' => $d->copy(), 'house_id' => $k1->id, 'feed_formulation_id' => $layer->id,
                'population_snapshot' => $population, 'created_by' => $owner?->id,
            ]);
            foreach ($target['lines'] as $i => $l) {
                $factor = 1 + ((($d->day + $i) % 5) - 2) / 100; // variasi realisasi ±2%
                $usage->lines()->create([
                    'feed_item_id' => $l['feed_item_id'],
                    'target_quantity' => $l['target_quantity'],
                    'actual_quantity' => round((float) $l['target_quantity'] * $factor, 3),
                ]);
            }
            if ($d->lt(Carbon::parse('2026-12-08'))) {
                $inv->postUsage($usage, $gudang);
            }
        }

        $this->call([EggDemoSeeder::class, SalesDemoSeeder::class]);
    }
}
