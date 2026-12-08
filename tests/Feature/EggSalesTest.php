<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\EggPrice;
use App\Models\EggSale;
use App\Models\User;
use App\Services\EggInventoryService;
use App\Services\EggSalesService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EggSalesTest extends TestCase
{
    use RefreshDatabase;

    private EggSalesService $sales;

    private EggInventoryService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-08 09:00');
        $this->seed(DatabaseSeeder::class);
        $this->sales = app(EggSalesService::class);
        $this->stock = app(EggInventoryService::class);

        EggPrice::create(['grade' => 'a', 'price_per_tray' => 55000, 'effective_date' => '2026-12-01']);
        EggPrice::create(['grade' => 'b', 'price_per_tray' => 50000, 'effective_date' => '2026-12-01']);
        $this->stock->record(EggGrade::A, EggMovementType::PenyesuaianTambah, 3000, '2026-12-01', 'Stok awal');
        $this->stock->record(EggGrade::B, EggMovementType::PenyesuaianTambah, 300, '2026-12-01', 'Stok awal');
    }

    /** @param array<int, array{0:string,1:int}> $lines */
    private function draft(array $lines, int $initialPayment = 0): EggSale
    {
        $prices = $this->sales->pricesOn('2026-12-08');
        $totals = $this->sales->totals(array_map(fn (array $l): array => ['grade' => $l[0], 'quantity' => $l[1], 'price_per_tray' => $prices[$l[0]]], $lines), 0);
        $sale = EggSale::create([
            'number' => 'PJT-'.uniqid(), 'sale_date' => '2026-12-08',
            'subtotal' => $totals['subtotal'], 'total' => $totals['total'],
            'initial_payment' => $initialPayment, 'initial_payment_method' => PaymentMethod::Tunai,
        ]);
        $sale->lines()->createMany($totals['lines']);

        return $sale;
    }

    private function signInAs(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_line_value_uses_price_per_tray_for_any_number_of_eggs(): void
    {
        $this->assertSame('1833333', $this->sales->lineTotal(1000, '55000'));
        $this->assertSame('550000', $this->sales->lineTotal(300, '55000'));
    }

    public function test_posting_reduces_stock_of_each_grade_and_records_payment_made_at_sale(): void
    {
        $sale = $this->sales->post($this->draft([['a', 600], ['b', 300]], 500000));

        $this->assertSame(DocumentStatus::Posted, $sale->status);
        $this->assertSame('1600000.00', $sale->total);
        $this->assertSame(2400, $this->stock->stockOf(EggGrade::A));
        $this->assertSame(0, $this->stock->stockOf(EggGrade::B));
        $this->assertSame('500000.00', $sale->amount_paid);
        $this->assertSame('sebagian', $sale->paymentStatus());
    }

    public function test_posting_is_refused_when_stock_is_short(): void
    {
        $sale = $this->draft([['b', 301]]);

        try {
            $this->sales->post($sale);
            $this->fail('Posting seharusnya ditolak.');
        } catch (BusinessRuleException) {
            $this->assertSame(DocumentStatus::Draft, $sale->refresh()->status);
            $this->assertSame(300, $this->stock->stockOf(EggGrade::B));
        }
    }

    public function test_price_change_does_not_change_existing_sale(): void
    {
        $sale = $this->sales->post($this->draft([['a', 300]]));

        EggPrice::create(['grade' => 'a', 'price_per_tray' => 60000, 'effective_date' => '2026-12-08']);

        $this->assertSame('55000.00', $sale->lines()->first()->price_per_tray);
        $this->assertSame('550000.00', $sale->refresh()->total);
        $this->assertSame('60000.00', $this->sales->pricesOn('2026-12-08')['a']);
    }

    public function test_future_price_is_not_used_before_its_date(): void
    {
        EggPrice::create(['grade' => 'a', 'price_per_tray' => 60000, 'effective_date' => '2026-12-15']);

        $this->assertSame('55000.00', $this->sales->pricesOn('2026-12-08')['a']);
    }

    public function test_payments_settle_the_balance_and_cannot_exceed_it(): void
    {
        $sale = $this->sales->post($this->draft([['a', 300]]));

        $this->sales->recordPayment($sale, 200000, '2026-12-08', PaymentMethod::Transfer);
        $this->assertSame('sebagian', $sale->refresh()->paymentStatus());

        try {
            $this->sales->recordPayment($sale, 350001, '2026-12-08', PaymentMethod::Tunai);
            $this->fail('Pembayaran berlebih seharusnya ditolak.');
        } catch (BusinessRuleException) {
            $this->sales->recordPayment($sale, 350000, '2026-12-08', PaymentMethod::Tunai);
            $this->assertSame('lunas', $sale->refresh()->paymentStatus());
            $this->assertSame('0.00', $sale->balance());
        }
    }

    public function test_cancelling_posted_sale_returns_eggs_to_stock(): void
    {
        $sale = $this->sales->post($this->draft([['a', 600]]));

        $this->sales->cancel($sale, 'Pelanggan batal');

        $this->assertSame(DocumentStatus::Cancelled, $sale->refresh()->status);
        $this->assertSame(3000, $this->stock->stockOf(EggGrade::A));
    }

    public function test_paid_sale_cannot_be_cancelled(): void
    {
        $sale = $this->sales->post($this->draft([['a', 300]], 100000));

        $this->expectException(BusinessRuleException::class);
        $this->sales->cancel($sale, 'Salah input');
    }

    public function test_sale_saved_through_app_uses_server_side_total_and_requires_due_date_for_credit(): void
    {
        $customer = Customer::create(['name' => 'Toko A']);
        $payload = [
            'sale_date' => '2026-12-08', 'customer_id' => $customer->id,
            'discount' => 10000, 'initial_payment' => 0, 'initial_payment_method' => 'tunai',
            'total' => 1, // diabaikan server
            'lines' => [['grade' => 'a', 'quantity' => 330, 'price_per_tray' => 55000]],
        ];
        $this->signInAs('penjualan@abmfarm.test');

        $this->post('/penjualan', $payload)->assertSessionHasErrors('due_date');

        $this->post('/penjualan', [...$payload, 'due_date' => '2026-12-15'])->assertRedirect();
        $sale = EggSale::sole();
        $this->assertSame('605000.00', $sale->subtotal);
        $this->assertSame('595000.00', $sale->total);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $this->signInAs('penjualan@abmfarm.test')->post('/penjualan', [
            'sale_date' => '2026-12-08', 'discount' => 600000, 'initial_payment' => 0, 'initial_payment_method' => 'tunai', 'due_date' => '2026-12-15',
            'lines' => [['grade' => 'a', 'quantity' => 300, 'price_per_tray' => 55000]],
        ])->assertSessionHasErrors('discount');
    }

    public function test_cracked_eggs_are_not_offered_for_sale(): void
    {
        $this->signInAs('penjualan@abmfarm.test')->post('/penjualan', [
            'sale_date' => '2026-12-08', 'initial_payment' => 0, 'initial_payment_method' => 'tunai', 'due_date' => '2026-12-15',
            'lines' => [['grade' => 'pecah', 'quantity' => 30, 'price_per_tray' => 10000]],
        ])->assertSessionHasErrors('lines.0.grade');
    }

    public function test_role_limits_for_sales(): void
    {
        $sale = $this->sales->post($this->draft([['a', 300]]));

        $this->signInAs('kandang@abmfarm.test')->get('/penjualan')->assertForbidden();

        $this->signInAs('keuangan@abmfarm.test');
        $this->get('/penjualan/baru')->assertForbidden();
        $this->post("/penjualan/{$sale->id}/bayar", ['amount' => 100000, 'paid_date' => '2026-12-08', 'method' => 'tunai'])->assertRedirect();
        $this->assertSame('100000.00', $sale->refresh()->amount_paid);

        $this->signInAs('supervisor@abmfarm.test')
            ->post('/master/harga-telur', ['grade' => 'a', 'price_per_tray' => 60000, 'effective_date' => '2026-12-09'])
            ->assertForbidden();
    }

    public function test_owner_sets_a_new_price(): void
    {
        $this->signInAs('owner@abmfarm.test')
            ->post('/master/harga-telur', ['grade' => 'b', 'price_per_tray' => 52000, 'effective_date' => '2026-12-08'])
            ->assertRedirect();

        $this->assertSame('52000.00', $this->sales->pricesOn('2026-12-08')['b']);
    }
}
