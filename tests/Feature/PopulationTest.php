<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\FeedFormulation;
use App\Models\FeedItem;
use App\Models\FlockCycle;
use App\Models\House;
use App\Services\FeedTargetCalculator;
use App\Services\PopulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PopulationTest extends TestCase
{
    use RefreshDatabase;

    private PopulationService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08');
        $this->svc = app(PopulationService::class);
    }

    private function cycle(string $code = 'S1', int $pop = 3000): FlockCycle
    {
        $house = House::create(['code' => 'K'.$code, 'name' => 'Kandang '.$code]);

        return $this->svc->checkIn([
            'code' => $code, 'house_id' => $house->id, 'hatch_date' => '2026-06-01',
            'checkin_date' => '2026-11-01', 'initial_population' => $pop,
        ]);
    }

    public function test_checkin_creates_population(): void
    {
        $c = $this->cycle();
        $this->assertSame(3000, $c->currentPopulation());
        $this->assertSame(MovementType::Masuk, $c->movements()->sole()->type);
    }

    public function test_mortality_and_culling_reduce_population(): void
    {
        $c = $this->cycle();
        $this->svc->recordReduction($c, MovementType::Mati, 5, '2026-12-01', ['cause' => 'Heat stress']);
        $this->svc->recordReduction($c, MovementType::Afkir, 20, '2026-12-02', ['unit_price' => 35000, 'buyer' => 'Pak Amir']);

        $this->assertSame(2975, $c->currentPopulation());
        $this->assertSame(2995, $c->populationAt(Carbon::parse('2026-12-01')));
    }

    public function test_population_cannot_go_negative(): void
    {
        $c = $this->cycle(pop: 10);
        $this->expectException(BusinessRuleException::class);
        $this->svc->recordReduction($c, MovementType::Mati, 11, '2026-12-01');
    }

    public function test_backdated_entry_cannot_make_later_population_negative(): void
    {
        $c = $this->cycle(pop: 10);
        $this->svc->recordReduction($c, MovementType::Afkir, 8, '2026-12-05');

        // Pada 1 Des populasi masih 10, tetapi setelah afkir 5 Des tinggal 2.
        $this->expectException(BusinessRuleException::class);
        $this->svc->recordReduction($c, MovementType::Mati, 3, '2026-12-01');
    }

    public function test_transfer_keeps_farm_total(): void
    {
        $a = $this->cycle('A', 1000);
        $b = $this->cycle('B', 500);
        $this->svc->transfer($a, $b, 200, '2026-12-03');

        $this->assertSame(800, $a->currentPopulation());
        $this->assertSame(700, $b->currentPopulation());
    }

    public function test_feed_target_matches_document_example(): void
    {
        $c = $this->cycle();
        $f = FeedFormulation::create(['name' => 'Layer', 'grams_per_bird' => 110, 'effective_date' => '2026-01-01']);
        foreach (['Jagung' => 50, 'Dedak' => 19.2, 'Konsentrat' => 30, 'Premix' => 0.8] as $name => $pct) {
            $f->lines()->create(['feed_item_id' => FeedItem::create(['name' => $name])->id, 'percentage' => $pct]);
        }

        $calc = app(FeedTargetCalculator::class);
        $result = $calc->calculate($calc->populationForHouse($c->house, Carbon::today()), $f);

        $this->assertSame('330.000', $result['total_kg']);
        $this->assertSame(['165.000', '63.360', '99.000', '2.640'], array_column($result['lines'], 'target_quantity'));
    }
}
