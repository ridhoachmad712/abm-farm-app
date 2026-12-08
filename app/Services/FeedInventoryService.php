<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\InventoryBatch;
use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;

/**
 * Persediaan pakan dengan metode FIFO.
 * - Penerimaan yang diposting membentuk batch dengan biaya unit masing-masing.
 * - Pemakaian mengambil batch tertua (yang sudah diterima pada tanggal pemakaian).
 * - Stok tidak pernah negatif; koreksi lewat pembatalan yang tercatat.
 */
class FeedInventoryService
{
    public function postReceipt(FeedReceipt $receipt, ?User $user = null): FeedReceipt
    {
        return DB::transaction(function () use ($receipt, $user) {
            $receipt = FeedReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if (! $receipt->isDraft()) {
                throw new BusinessRuleException('Hanya penerimaan berstatus Draft yang dapat diposting.');
            }
            $lines = $receipt->lines()->with('feedItem')->get();
            if ($lines->isEmpty()) {
                throw new BusinessRuleException('Penerimaan belum memiliki baris bahan.');
            }

            $total = '0';
            foreach ($lines as $i => $line) {
                if (! Decimal::isPositive($line->quantity)) {
                    throw new BusinessRuleException("Jumlah {$line->feedItem->name} harus lebih dari 0.");
                }
                if (Decimal::cmp($line->unit_price, '0') < 0 || Decimal::cmp($line->extra_cost, '0') < 0) {
                    throw new BusinessRuleException("Harga atau biaya tambahan {$line->feedItem->name} tidak valid.");
                }

                $lineTotal = Decimal::round(Decimal::add(Decimal::mul($line->quantity, $line->unit_price), $line->extra_cost), 2);
                $unitCost = Decimal::round(Decimal::div($lineTotal, $line->quantity), 4);
                $line->update(['line_total' => $lineTotal]);

                InventoryBatch::create([
                    'batch_number' => $receipt->number.'-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'feed_item_id' => $line->feed_item_id,
                    'feed_receipt_line_id' => $line->id,
                    'received_date' => $receipt->receipt_date,
                    'quantity_in' => $line->quantity,
                    'quantity_remaining' => $line->quantity,
                    'unit_cost' => $unitCost,
                    'status' => 'aktif',
                ]);
                $total = Decimal::add($total, $lineTotal, 2);
            }

            $receipt->update([
                'status' => DocumentStatus::Posted,
                'total_amount' => $total,
                'posted_at' => now(),
                'posted_by' => $user?->id,
            ]);

            return $receipt->refresh();
        });
    }

    /** Pembatalan hanya bila belum ada batch dari penerimaan ini yang terpakai. */
    public function cancelReceipt(FeedReceipt $receipt, string $reason, ?User $user = null): FeedReceipt
    {
        $this->requireReason($reason);

        return DB::transaction(function () use ($receipt, $reason, $user) {
            $receipt = FeedReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status === DocumentStatus::Cancelled) {
                throw new BusinessRuleException('Penerimaan sudah dibatalkan.');
            }

            if ($receipt->status === DocumentStatus::Posted) {
                $batches = InventoryBatch::whereIn('feed_receipt_line_id', $receipt->lines()->pluck('id'))->lockForUpdate()->get();
                foreach ($batches as $batch) {
                    if (Decimal::cmp($batch->quantity_remaining, $batch->quantity_in) !== 0 || $batch->allocations()->exists()) {
                        throw new BusinessRuleException("Batch {$batch->batch_number} sudah terpakai. Batalkan dulu pemakaian yang mengambil batch ini, atau buat penyesuaian stok.");
                    }
                }
                foreach ($batches as $batch) {
                    $batch->update(['quantity_remaining' => 0, 'status' => 'dibatalkan']);
                }
            }

            $receipt->update([
                'status' => DocumentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user?->id,
                'cancel_reason' => $reason,
            ]);

            return $receipt->refresh();
        });
    }

    public function postUsage(FeedUsage $usage, ?User $user = null): FeedUsage
    {
        return DB::transaction(function () use ($usage, $user) {
            $usage = FeedUsage::whereKey($usage->id)->lockForUpdate()->firstOrFail();
            if (! $usage->isDraft()) {
                throw new BusinessRuleException('Hanya pemakaian berstatus Draft yang dapat diposting.');
            }
            $lines = $usage->lines()->with('feedItem')->get();
            if ($lines->isEmpty()) {
                throw new BusinessRuleException('Pemakaian belum memiliki baris bahan.');
            }
            if ($lines->pluck('feed_item_id')->duplicates()->isNotEmpty()) {
                throw new BusinessRuleException('Satu bahan hanya boleh muncul sekali dalam satu pemakaian.');
            }

            $usageTotal = '0';
            foreach ($lines as $line) {
                $needed = (string) $line->actual_quantity;
                if (! Decimal::isPositive($needed)) {
                    throw new BusinessRuleException("Jumlah pemakaian {$line->feedItem->name} harus lebih dari 0.");
                }

                $batches = InventoryBatch::query()
                    ->where('feed_item_id', $line->feed_item_id)
                    ->where('status', 'aktif')
                    ->where('quantity_remaining', '>', 0)
                    ->whereDate('received_date', '<=', $usage->usage_date)
                    ->orderBy('received_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $available = $batches->reduce(fn ($c, $b) => Decimal::add($c, $b->quantity_remaining, 3), '0');
                if (Decimal::cmp($available, $needed) < 0) {
                    throw new BusinessRuleException(sprintf(
                        'Stok %s tidak cukup per %s: dibutuhkan %s %s, tersedia %s %s.',
                        $line->feedItem->name,
                        $usage->usage_date->format('d-m-Y'),
                        self::fmt($needed), $line->feedItem->unit,
                        self::fmt($available), $line->feedItem->unit,
                    ));
                }

                $remaining = $needed;
                $lineCost = '0';
                foreach ($batches as $batch) {
                    if (! Decimal::isPositive($remaining)) {
                        break;
                    }
                    $take = Decimal::min((string) $batch->quantity_remaining, $remaining);
                    $cost = Decimal::round(Decimal::mul($take, $batch->unit_cost), 2);

                    $line->allocations()->create([
                        'inventory_batch_id' => $batch->id,
                        'quantity' => $take,
                        'unit_cost' => $batch->unit_cost,
                        'cost' => $cost,
                    ]);

                    $left = Decimal::sub($batch->quantity_remaining, $take, 3);
                    $batch->update([
                        'quantity_remaining' => $left,
                        'status' => Decimal::isPositive($left) ? 'aktif' : 'habis',
                    ]);

                    $remaining = Decimal::sub($remaining, $take, 3);
                    $lineCost = Decimal::add($lineCost, $cost, 2);
                }

                $line->update(['total_cost' => $lineCost]);
                $usageTotal = Decimal::add($usageTotal, $lineCost, 2);
            }

            $usage->update([
                'status' => DocumentStatus::Posted,
                'total_cost' => $usageTotal,
                'posted_at' => now(),
                'posted_by' => $user?->id,
            ]);

            return $usage->refresh();
        });
    }

    /** Mengembalikan kuantitas ke batch asal; rincian alokasi tetap disimpan sebagai jejak. */
    public function cancelUsage(FeedUsage $usage, string $reason, ?User $user = null): FeedUsage
    {
        $this->requireReason($reason);

        return DB::transaction(function () use ($usage, $reason, $user) {
            $usage = FeedUsage::whereKey($usage->id)->lockForUpdate()->firstOrFail();
            if ($usage->status === DocumentStatus::Cancelled) {
                throw new BusinessRuleException('Pemakaian sudah dibatalkan.');
            }

            if ($usage->status === DocumentStatus::Posted) {
                foreach ($usage->lines()->with('allocations')->get() as $line) {
                    foreach ($line->allocations as $alloc) {
                        $batch = InventoryBatch::whereKey($alloc->inventory_batch_id)->lockForUpdate()->firstOrFail();
                        $batch->update([
                            'quantity_remaining' => Decimal::add($batch->quantity_remaining, $alloc->quantity, 3),
                            'status' => 'aktif',
                        ]);
                    }
                }
            }

            $usage->update([
                'status' => DocumentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user?->id,
                'cancel_reason' => $reason,
            ]);

            return $usage->refresh();
        });
    }

    /** Stok dan nilai persediaan per bahan (dari batch yang masih tersisa). */
    public function stockSummary(FeedItem $item): array
    {
        $qty = '0';
        $value = '0';
        foreach ($item->openBatches()->get() as $batch) {
            $qty = Decimal::add($qty, $batch->quantity_remaining, 3);
            $value = Decimal::add($value, Decimal::round(Decimal::mul($batch->quantity_remaining, $batch->unit_cost), 2), 2);
        }

        return ['quantity' => $qty, 'value' => $value];
    }

    private function requireReason(string $reason): void
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan pembatalan wajib diisi.');
        }
    }

    private static function fmt(string $n): string
    {
        return number_format((float) $n, 3, ',', '.');
    }
}
