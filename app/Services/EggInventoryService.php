<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\EggMovement;
use App\Models\EggProduction;
use App\Models\User;
use App\Support\EggCount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Stok telur per grade, dalam butir.
 * - Produksi yang diposting (disetujui) menambah stok.
 * - Pengurangan selalu menyebut grade dan jumlah; stok tidak pernah negatif.
 * - Koreksi lewat pembatalan atau penyesuaian yang tercatat, bukan menghapus data.
 */
class EggInventoryService
{
    /** @return array<string, int> stok per grade (kunci = nilai EggGrade) */
    public function stock(): array
    {
        $sums = EggMovement::query()
            ->selectRaw('grade, SUM(quantity) as total')
            ->groupBy('grade')
            ->pluck('total', 'grade');

        $out = [];
        foreach (EggGrade::cases() as $grade) {
            $out[$grade->value] = (int) ($sums[$grade->value] ?? 0);
        }

        return $out;
    }

    public function stockOf(EggGrade $grade): int
    {
        return (int) EggMovement::where('grade', $grade)->sum('quantity');
    }

    public function postProduction(EggProduction $production, ?User $user = null): EggProduction
    {
        return DB::transaction(function () use ($production, $user) {
            $production = EggProduction::whereKey($production->id)->lockForUpdate()->firstOrFail();
            if (! $production->isDraft()) {
                throw new BusinessRuleException('Hanya laporan produksi berstatus Draft yang dapat diposting.');
            }
            if ($production->total() <= 0) {
                throw new BusinessRuleException('Laporan produksi belum berisi jumlah telur.');
            }

            foreach (EggGrade::cases() as $grade) {
                $quantity = $production->quantityOf($grade);
                if ($quantity > 0) {
                    $production->movements()->create([
                        'movement_date' => $production->production_date,
                        'grade' => $grade,
                        'type' => EggMovementType::Produksi,
                        'quantity' => $quantity,
                        'created_by' => $user?->id,
                    ]);
                }
            }

            $production->update([
                'status' => DocumentStatus::Posted,
                'posted_at' => now(),
                'posted_by' => $user?->id,
            ]);

            return $production->refresh();
        });
    }

    /** Laporan yang sudah diposting hanya bisa dibatalkan bila telurnya masih ada di stok. */
    public function cancelProduction(EggProduction $production, string $reason, ?User $user = null): EggProduction
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($production, $reason, $user) {
            $production = EggProduction::whereKey($production->id)->lockForUpdate()->firstOrFail();
            if ($production->status === DocumentStatus::Cancelled) {
                throw new BusinessRuleException('Laporan produksi sudah dibatalkan.');
            }

            if ($production->status === DocumentStatus::Posted) {
                foreach (EggGrade::cases() as $grade) {
                    $quantity = $production->quantityOf($grade);
                    if ($quantity > 0 && $this->stockOf($grade) < $quantity) {
                        throw new BusinessRuleException(sprintf(
                            'Stok %s tinggal %s, kurang dari %s yang akan ditarik. Sebagian telur dari laporan ini sudah keluar; buat penyesuaian stok bila perlu.',
                            $grade->label(), EggCount::format($this->stockOf($grade)), EggCount::format($quantity),
                        ));
                    }
                }
                foreach (EggGrade::cases() as $grade) {
                    $quantity = $production->quantityOf($grade);
                    if ($quantity > 0) {
                        $production->movements()->create([
                            'movement_date' => Carbon::today(),
                            'grade' => $grade,
                            'type' => EggMovementType::BatalProduksi,
                            'quantity' => -$quantity,
                            'notes' => $reason,
                            'created_by' => $user?->id,
                        ]);
                    }
                }
            }

            $production->update([
                'status' => DocumentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user?->id,
                'cancel_reason' => $reason,
            ]);

            return $production->refresh();
        });
    }

    /** Catatan manual dari halaman stok: pemakaian internal, rusak, atau penyesuaian. */
    public function record(EggGrade $grade, EggMovementType $type, int $quantity, Carbon|string $date, ?string $notes = null, ?User $user = null): EggMovement
    {
        if (! $type->isManual()) {
            throw new BusinessRuleException('Jenis pergerakan ini tidak dapat dicatat manual.');
        }
        if ($quantity <= 0) {
            throw new BusinessRuleException('Jumlah harus lebih dari 0 butir.');
        }

        return DB::transaction(function () use ($grade, $type, $quantity, $date, $notes, $user) {
            if (! $type->isIncrease()) {
                $available = $this->stockOf($grade);
                if ($available < $quantity) {
                    throw new BusinessRuleException(sprintf(
                        'Stok %s tidak cukup: tersedia %s, akan dikurangi %s.',
                        $grade->label(), EggCount::format($available), EggCount::format($quantity),
                    ));
                }
            }

            return EggMovement::create([
                'movement_date' => Carbon::parse($date),
                'grade' => $grade,
                'type' => $type,
                'quantity' => $type->isIncrease() ? $quantity : -$quantity,
                'notes' => $notes,
                'created_by' => $user?->id,
            ]);
        });
    }
}
