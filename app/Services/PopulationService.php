<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\FlockCycle;
use App\Models\FlockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PopulationService
{
    /** Check-in ayam: membuat siklus sekaligus mutasi "masuk". */
    public function checkIn(array $data, ?User $user = null): FlockCycle
    {
        if ((int) ($data['initial_population'] ?? 0) <= 0) {
            throw new BusinessRuleException('Jumlah ayam masuk harus lebih dari 0.');
        }

        return DB::transaction(function () use ($data, $user) {
            $cycle = FlockCycle::create([...$data, 'status' => 'aktif', 'created_by' => $user?->id]);

            $cycle->movements()->create([
                'movement_date' => $cycle->checkin_date,
                'type' => MovementType::Masuk,
                'quantity' => $cycle->initial_population,
                'notes' => 'Check-in ayam',
                'created_by' => $user?->id,
            ]);

            return $cycle;
        });
    }

    /** Kematian, afkir, atau keluar lainnya. Populasi tidak boleh negatif pada tanggal mana pun. */
    public function recordReduction(FlockCycle $cycle, MovementType $type, int $quantity, Carbon|string $date, array $extra = [], ?User $user = null): FlockMovement
    {
        if ($type->sign() > 0 || in_array($type, [MovementType::PindahKeluar], true)) {
            throw new BusinessRuleException('Gunakan check-in atau transfer untuk jenis mutasi ini.');
        }

        return DB::transaction(function () use ($cycle, $type, $quantity, $date, $extra, $user) {
            $cycle = FlockCycle::whereKey($cycle->id)->lockForUpdate()->firstOrFail();
            $date = Carbon::parse($date)->startOfDay();
            $this->guardReduction($cycle, $quantity, $date);

            return $cycle->movements()->create([
                ...$extra,
                'movement_date' => $date,
                'type' => $type,
                'quantity' => $quantity,
                'created_by' => $user?->id,
            ]);
        });
    }

    /** Perpindahan antar kandang: total populasi peternakan tidak berubah. */
    public function transfer(FlockCycle $from, FlockCycle $to, int $quantity, Carbon|string $date, ?string $notes = null, ?User $user = null): void
    {
        if ($from->is($to)) {
            throw new BusinessRuleException('Siklus asal dan tujuan tidak boleh sama.');
        }

        DB::transaction(function () use ($from, $to, $quantity, $date, $notes, $user) {
            $ids = [$from->id, $to->id];
            sort($ids); // urutan kunci konsisten untuk mencegah deadlock
            $locked = FlockCycle::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $locked[$from->id];
            $to = $locked[$to->id];
            $date = Carbon::parse($date)->startOfDay();

            $this->guardReduction($from, $quantity, $date);
            $this->guardActive($to, $date);

            $from->movements()->create([
                'movement_date' => $date, 'type' => MovementType::PindahKeluar, 'quantity' => $quantity,
                'related_flock_cycle_id' => $to->id, 'notes' => $notes, 'created_by' => $user?->id,
            ]);
            $to->movements()->create([
                'movement_date' => $date, 'type' => MovementType::PindahMasuk, 'quantity' => $quantity,
                'related_flock_cycle_id' => $from->id, 'notes' => $notes, 'created_by' => $user?->id,
            ]);
        });
    }

    private function guardActive(FlockCycle $cycle, Carbon $date): void
    {
        if ($cycle->status !== 'aktif') {
            throw new BusinessRuleException("Siklus {$cycle->code} sudah selesai.");
        }
        if ($date->lt($cycle->checkin_date)) {
            throw new BusinessRuleException("Tanggal tidak boleh sebelum tanggal check-in siklus {$cycle->code} ({$cycle->checkin_date->format('d-m-Y')}).");
        }
        if ($date->gt(Carbon::today())) {
            throw new BusinessRuleException('Tanggal mutasi tidak boleh di masa depan.');
        }
    }

    /**
     * Pengurangan sebesar $quantity pada $date tidak boleh membuat populasi negatif
     * pada tanggal tersebut maupun sesudahnya (penting untuk input mundur).
     */
    private function guardReduction(FlockCycle $cycle, int $quantity, Carbon $date): void
    {
        if ($quantity <= 0) {
            throw new BusinessRuleException('Jumlah ekor harus lebih dari 0.');
        }
        $this->guardActive($cycle, $date);

        $running = 0;
        $minFromDate = null;
        $rows = $cycle->movements()
            ->selectRaw('movement_date, type, SUM(quantity) as qty')
            ->groupBy('movement_date', 'type')
            ->orderBy('movement_date')
            ->toBase()
            ->get()
            ->groupBy(fn ($r) => Carbon::parse($r->movement_date)->toDateString());

        $populationAtDate = null;
        foreach ($rows as $day => $dayRows) {
            foreach ($dayRows as $r) {
                $running += MovementType::from($r->type)->sign() * (int) $r->qty;
            }
            if ($day <= $date->toDateString()) {
                $populationAtDate = $running;
            } else {
                $minFromDate = $minFromDate === null ? $running : min($minFromDate, $running);
            }
        }
        $populationAtDate ??= 0;
        $available = $minFromDate === null ? $populationAtDate : min($populationAtDate, $minFromDate);

        if ($quantity > $available) {
            throw new BusinessRuleException("Jumlah melebihi populasi siklus {$cycle->code}: tersedia {$available} ekor pada/sesudah tanggal tersebut, diminta {$quantity} ekor.");
        }
    }
}
