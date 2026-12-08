<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\EggPrice;
use App\Models\EggSale;
use App\Models\EggSalePayment;
use App\Models\User;
use App\Support\Decimal;
use App\Support\EggCount;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penjualan telur per grade.
 * - Jumlah dalam butir; harga per rak. Nilai baris = butir × harga per rak ÷ isi rak, dibulatkan ke rupiah.
 * - Harga disalin ke transaksi (snapshot); perubahan harga master tidak mengubah transaksi lama.
 * - Posting mengurangi stok grade terkait. Nilai penjualan, uang diterima, dan piutang dicatat terpisah.
 */
class EggSalesService
{
    public function __construct(private EggInventoryService $inventory) {}

    /** @return array<string, string|null> harga per rak yang berlaku per grade pada tanggal tersebut */
    public function pricesOn(CarbonInterface|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $out = [];
        foreach (EggGrade::saleable() as $grade) {
            $out[$grade->value] = EggPrice::where('grade', $grade)
                ->whereDate('effective_date', '<=', $date)
                ->orderByDesc('effective_date')->orderByDesc('id')
                ->value('price_per_tray');
        }

        return $out;
    }

    public function lineTotal(int $quantity, string|int|float $pricePerTray): string
    {
        return Decimal::round(Decimal::div(Decimal::mul($quantity, $pricePerTray), EggCount::perTray()), 0);
    }

    /**
     * Hitung nilai baris, subtotal, dan total dari data form.
     *
     * @param  array<int, array{grade:string,quantity:int|string,price_per_tray:string|int|float}>  $lines
     * @return array{lines: array<int, array<string, mixed>>, subtotal: string, total: string}
     */
    public function totals(array $lines, string|int|float $discount): array
    {
        $subtotal = '0';
        foreach ($lines as &$line) {
            $line['line_total'] = $this->lineTotal((int) $line['quantity'], $line['price_per_tray']);
            $subtotal = Decimal::add($subtotal, $line['line_total'], 2);
        }
        unset($line);

        return [
            'lines' => $lines,
            'subtotal' => Decimal::round($subtotal, 2),
            'total' => Decimal::round(Decimal::sub($subtotal, $discount), 2),
        ];
    }

    public function post(EggSale $sale, ?User $user = null): EggSale
    {
        return DB::transaction(function () use ($sale, $user) {
            $sale = EggSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (! $sale->isDraft()) {
                throw new BusinessRuleException('Hanya penjualan berstatus Draft yang dapat diposting.');
            }
            $lines = $sale->lines()->get();
            if ($lines->isEmpty()) {
                throw new BusinessRuleException('Penjualan belum memiliki baris telur.');
            }

            $needed = [];
            foreach ($lines as $line) {
                $needed[$line->grade->value] = ($needed[$line->grade->value] ?? 0) + $line->quantity;
            }
            foreach ($needed as $grade => $quantity) {
                $grade = EggGrade::from($grade);
                $available = $this->inventory->stockOf($grade);
                if ($available < $quantity) {
                    throw new BusinessRuleException(sprintf(
                        'Stok %s tidak cukup: tersedia %s, dijual %s.',
                        $grade->label(), EggCount::format($available), EggCount::format($quantity),
                    ));
                }
            }

            foreach ($needed as $grade => $quantity) {
                $sale->movements()->create([
                    'movement_date' => $sale->sale_date,
                    'grade' => $grade,
                    'type' => EggMovementType::Penjualan,
                    'quantity' => -$quantity,
                    'created_by' => $user?->id,
                ]);
            }

            $sale->update([
                'status' => DocumentStatus::Posted,
                'posted_at' => now(),
                'posted_by' => $user?->id,
            ]);

            if (Decimal::isPositive($sale->initial_payment)) {
                $this->addPayment($sale, (string) $sale->initial_payment, $sale->sale_date, $sale->initial_payment_method, 'Dibayar saat transaksi', $user);
            }

            return $sale->refresh();
        });
    }

    /** Pembatalan mengembalikan telur ke stok. Ditolak bila sudah ada pembayaran yang tercatat. */
    public function cancel(EggSale $sale, string $reason, ?User $user = null): EggSale
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($sale, $reason, $user) {
            $sale = EggSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->status === DocumentStatus::Cancelled) {
                throw new BusinessRuleException('Penjualan sudah dibatalkan.');
            }

            if ($sale->status === DocumentStatus::Posted) {
                if ($sale->payments()->exists()) {
                    throw new BusinessRuleException('Penjualan ini sudah menerima pembayaran. Selesaikan pengembalian uang ke pelanggan di luar aplikasi, lalu minta Owner menangani koreksinya.');
                }
                foreach ($sale->lines()->get()->groupBy(fn ($l) => $l->grade->value) as $grade => $lines) {
                    $sale->movements()->create([
                        'movement_date' => Carbon::today(),
                        'grade' => $grade,
                        'type' => EggMovementType::BatalPenjualan,
                        'quantity' => (int) $lines->sum('quantity'),
                        'notes' => $reason,
                        'created_by' => $user?->id,
                    ]);
                }
            }

            $sale->update([
                'status' => DocumentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user?->id,
                'cancel_reason' => $reason,
            ]);

            return $sale->refresh();
        });
    }

    public function recordPayment(EggSale $sale, string|int|float $amount, CarbonInterface|string $date, PaymentMethod $method, ?string $notes = null, ?User $user = null): EggSalePayment
    {
        return DB::transaction(function () use ($sale, $amount, $date, $method, $notes, $user) {
            $sale = EggSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->status !== DocumentStatus::Posted) {
                throw new BusinessRuleException('Pembayaran hanya untuk penjualan yang sudah diposting.');
            }

            return $this->addPayment($sale, (string) $amount, $date, $method, $notes, $user);
        });
    }

    public function markDelivered(EggSale $sale): EggSale
    {
        if ($sale->status !== DocumentStatus::Posted) {
            throw new BusinessRuleException('Hanya penjualan yang sudah diposting yang dapat ditandai diserahkan.');
        }
        $sale->update(['delivery_status' => 'diserahkan', 'delivered_at' => now()]);

        return $sale;
    }

    private function addPayment(EggSale $sale, string $amount, CarbonInterface|string $date, PaymentMethod $method, ?string $notes, ?User $user): EggSalePayment
    {
        if (! Decimal::isPositive($amount)) {
            throw new BusinessRuleException('Jumlah pembayaran harus lebih dari 0.');
        }
        if (Decimal::cmp($amount, $sale->balance()) > 0) {
            throw new BusinessRuleException('Jumlah pembayaran melebihi sisa tagihan Rp'.number_format((float) $sale->balance(), 0, ',', '.').'.');
        }

        $payment = $sale->payments()->create([
            'paid_date' => Carbon::parse($date),
            'amount' => Decimal::round($amount, 2),
            'method' => $method,
            'notes' => $notes,
            'created_by' => $user?->id,
        ]);
        $sale->update(['amount_paid' => Decimal::add($sale->amount_paid, $amount, 2)]);

        return $payment;
    }
}
