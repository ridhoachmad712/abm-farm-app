<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\EggProduction;
use App\Models\House;
use App\Models\User;
use App\Services\EggInventoryService;
use App\Support\EggCount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EggInventoryTest extends TestCase
{
    use RefreshDatabase;

    private EggInventoryService $svc;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-08 09:00');
        $this->seed(DatabaseSeeder::class);
        $this->svc = app(EggInventoryService::class);
        $this->house = House::create(['code' => 'K1', 'name' => 'Kandang 1']);
    }

    /** @param array{grade_a?:int,grade_b?:int,grade_c?:int,cracked?:int} $counts */
    private function production(array $counts, string $date = '2026-12-07'): EggProduction
    {
        return EggProduction::create([
            'number' => 'PRT-'.uniqid(),
            'production_date' => $date,
            'house_id' => $this->house->id,
            ...$counts,
        ]);
    }

    private function signInAs(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_posting_production_adds_stock_per_grade(): void
    {
        $production = $this->svc->postProduction($this->production(['grade_a' => 2000, 'grade_b' => 500, 'grade_c' => 100, 'cracked' => 25]));

        $this->assertSame(DocumentStatus::Posted, $production->status);
        $this->assertSame(['a' => 2000, 'b' => 500, 'c' => 100, 'pecah' => 25], $this->svc->stock());
    }

    public function test_production_can_only_be_posted_once(): void
    {
        $production = $this->svc->postProduction($this->production(['grade_a' => 300]));

        $this->expectException(BusinessRuleException::class);
        $this->svc->postProduction($production);
    }

    public function test_cancelling_posted_production_removes_its_eggs_from_stock(): void
    {
        $production = $this->svc->postProduction($this->production(['grade_a' => 300, 'cracked' => 10]));

        $this->svc->cancelProduction($production, 'Salah input kandang');

        $this->assertSame(DocumentStatus::Cancelled, $production->refresh()->status);
        $this->assertSame(['a' => 0, 'b' => 0, 'c' => 0, 'pecah' => 0], $this->svc->stock());
    }

    public function test_posted_production_cannot_be_cancelled_after_its_eggs_left_stock(): void
    {
        $production = $this->svc->postProduction($this->production(['grade_a' => 300]));
        $this->svc->record(EggGrade::A, EggMovementType::PemakaianInternal, 60, '2026-12-08', 'Konsumsi');

        try {
            $this->svc->cancelProduction($production, 'Salah input');
            $this->fail('Pembatalan seharusnya ditolak.');
        } catch (BusinessRuleException) {
            $this->assertSame(DocumentStatus::Posted, $production->refresh()->status);
            $this->assertSame(240, $this->svc->stockOf(EggGrade::A));
        }
    }

    public function test_reduction_cannot_exceed_stock_of_that_grade(): void
    {
        $this->svc->postProduction($this->production(['grade_a' => 300, 'grade_b' => 30]));

        $this->expectException(BusinessRuleException::class);
        $this->svc->record(EggGrade::B, EggMovementType::Rusak, 31, '2026-12-08', 'Retak');
    }

    public function test_adjustment_can_add_or_remove_stock(): void
    {
        $this->svc->record(EggGrade::C, EggMovementType::PenyesuaianTambah, 45, '2026-12-08', 'Hitung ulang');
        $this->svc->record(EggGrade::C, EggMovementType::PenyesuaianKurang, 15, '2026-12-08', 'Hitung ulang');

        $this->assertSame(30, $this->svc->stockOf(EggGrade::C));
    }

    public function test_egg_count_shows_full_trays_and_loose_eggs(): void
    {
        $this->assertSame('10 rak', EggCount::format(300));
        $this->assertSame('33 rak + 10 butir', EggCount::format(1000));
        $this->assertSame('12 butir', EggCount::format(12));
        $this->assertSame('0 butir', EggCount::format(0));
    }

    public function test_petugas_kandang_reports_production_as_draft_but_cannot_post_it(): void
    {
        $this->signInAs('kandang@abmfarm.test');

        $this->post('/produksi-telur', [
            'production_date' => '2026-12-08', 'house_id' => $this->house->id,
            'grade_a' => 2400, 'grade_b' => 300, 'grade_c' => 90, 'cracked' => 12,
        ])->assertRedirect();

        $production = EggProduction::sole();
        $this->assertSame(DocumentStatus::Draft, $production->status);
        $this->assertSame(2802, $production->total());
        $this->assertSame(0, $this->svc->stockOf(EggGrade::A));

        $this->post("/produksi-telur/{$production->id}/posting")->assertForbidden();
    }

    public function test_supervisor_posting_through_the_app_adds_stock(): void
    {
        $production = $this->production(['grade_a' => 600]);

        $this->signInAs('supervisor@abmfarm.test')->post("/produksi-telur/{$production->id}/posting")->assertRedirect();

        $this->assertSame(600, $this->svc->stockOf(EggGrade::A));
    }

    public function test_one_production_report_per_house_per_day(): void
    {
        $this->production(['grade_a' => 100], '2026-12-08');

        $this->signInAs('kandang@abmfarm.test')->post('/produksi-telur', [
            'production_date' => '2026-12-08', 'house_id' => $this->house->id,
            'grade_a' => 50, 'grade_b' => 0, 'grade_c' => 0, 'cracked' => 0,
        ])->assertSessionHasErrors('production_date');
    }

    public function test_production_report_needs_at_least_one_egg(): void
    {
        $this->signInAs('kandang@abmfarm.test')->post('/produksi-telur', [
            'production_date' => '2026-12-08', 'house_id' => $this->house->id,
            'grade_a' => 0, 'grade_b' => 0, 'grade_c' => 0, 'cracked' => 0,
        ])->assertSessionHasErrors('grade_a');

        $this->assertSame(0, EggProduction::count());
    }

    public function test_sales_staff_can_view_egg_stock_but_not_change_it(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true])->assignRole(Role::PetugasPenjualan->value));

        $this->get('/stok-telur')->assertOk();
        $this->get('/stok-telur/catat')->assertForbidden();
        $this->post('/stok-telur', [
            'movement_date' => '2026-12-08', 'grade' => 'a', 'type' => 'penyesuaian_tambah', 'quantity' => 30, 'notes' => 'x',
        ])->assertForbidden();
    }
}
