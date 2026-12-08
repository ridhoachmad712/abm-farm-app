<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\EggPrice;
use App\Models\EggSale;
use App\Models\User;
use App\Services\EggSalesService;
use App\Support\DocumentNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data simulasi penjualan (BUKAN data aktual): harga contoh per rak, tiga pelanggan,
 * satu penjualan lunas, satu kredit dibayar sebagian, dan satu draft.
 */
class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Customer::exists()) {
            return;
        }

        $owner = User::where('email', 'owner@abmfarm.test')->first();
        $seller = User::where('email', 'penjualan@abmfarm.test')->first() ?? $owner;
        $service = app(EggSalesService::class);

        foreach (['a' => 55000, 'b' => 50000, 'c' => 45000] as $grade => $price) {
            EggPrice::create(['grade' => $grade, 'price_per_tray' => $price, 'effective_date' => '2026-12-01', 'notes' => 'Harga contoh', 'created_by' => $owner?->id]);
        }

        $toko = Customer::create(['name' => 'Toko Sembako Berkah', 'phone' => '0812-0000-0001', 'address' => 'Jl. Contoh No. 1, Makassar']);
        $warung = Customer::create(['name' => 'Warung Makan Daeng', 'phone' => '0812-0000-0002']);
        Customer::create(['name' => 'Agen Telur Sejahtera', 'phone' => '0812-0000-0003', 'address' => 'Pasar Contoh, Makassar']);

        $sales = [
            ['2026-12-06', $toko, [['a', 1500], ['b', 600]], 'lunas'],
            ['2026-12-07', $warung, [['a', 900], ['c', 300]], 'sebagian'],
            ['2026-12-08', $toko, [['a', 1200]], 'draft'],
        ];

        foreach ($sales as [$date, $customer, $lines, $state]) {
            $prices = $service->pricesOn($date);
            $lines = array_map(fn (array $l): array => ['grade' => $l[0], 'quantity' => $l[1], 'price_per_tray' => $prices[$l[0]]], $lines);
            $totals = $service->totals($lines, 0);

            $sale = EggSale::create([
                'number' => DocumentNumber::next('PJT', 'egg_sales', Carbon::parse($date)),
                'sale_date' => $date,
                'customer_id' => $customer->id,
                'status' => DocumentStatus::Draft,
                'subtotal' => $totals['subtotal'],
                'total' => $totals['total'],
                'initial_payment' => $state === 'lunas' ? $totals['total'] : ($state === 'sebagian' ? 500000 : 0),
                'initial_payment_method' => PaymentMethod::Tunai,
                'due_date' => $state === 'lunas' ? null : Carbon::parse($date)->addDays(7),
                'created_by' => $seller?->id,
            ]);
            $sale->lines()->createMany($totals['lines']);

            if ($state !== 'draft') {
                $service->post($sale, $seller);
            }
        }
    }
}
