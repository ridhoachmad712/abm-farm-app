<?php

namespace App\Filament\Widgets;

use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Filament\Support\Fmt;
use App\Models\FeedItem;
use App\Models\FeedUsage;
use App\Models\FlockCycle;
use App\Models\FlockMovement;
use App\Services\FeedInventoryService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class FarmStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = Carbon::today();
        $cycles = FlockCycle::where('status', 'aktif')->get();
        $population = $cycles->sum(fn ($c) => $c->currentPopulation());

        $deadToday = (int) FlockMovement::where('type', MovementType::Mati)->whereDate('movement_date', $today)->sum('quantity');
        $deadMonth = (int) FlockMovement::where('type', MovementType::Mati)
            ->whereBetween('movement_date', [$today->copy()->startOfMonth(), $today])->sum('quantity');

        $svc = app(FeedInventoryService::class);
        $items = FeedItem::where('is_active', true)->get();
        $low = $items->filter(fn ($i) => (float) $svc->stockSummary($i)['quantity'] <= (float) $i->min_stock);

        $stats = [
            Stat::make('Populasi aktif', number_format($population, 0, ',', '.').' ekor')
                ->description($cycles->count().' siklus aktif · per '.$today->format('d-m-Y'))
                ->icon('heroicon-o-user-group'),
            Stat::make('Kematian hari ini', number_format($deadToday, 0, ',', '.').' ekor')
                ->description('Bulan ini: '.number_format($deadMonth, 0, ',', '.').' ekor')
                ->color($deadToday > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-heart'),
            Stat::make('Bahan di bawah minimum', $low->count().' bahan')
                ->description($low->isEmpty() ? 'Semua stok aman' : $low->pluck('name')->implode(', '))
                ->color($low->isEmpty() ? 'success' : 'danger')
                ->icon('heroicon-o-exclamation-triangle'),
        ];

        if (auth()->user()?->canSeeCosts()) {
            $value = $items->sum(fn ($i) => (float) $svc->stockSummary($i)['value']);
            $costMonth = (float) FeedUsage::where('status', DocumentStatus::Posted)
                ->whereBetween('usage_date', [$today->copy()->startOfMonth(), $today])->sum('total_cost');
            $stats[] = Stat::make('Nilai persediaan pakan', Fmt::rp($value))
                ->description('Metode FIFO')->icon('heroicon-o-banknotes');
            $stats[] = Stat::make('Biaya pakan bulan ini', Fmt::rp($costMonth))
                ->description($today->translatedFormat('F Y').' · pemakaian diposting')->icon('heroicon-o-receipt-percent');
        }

        $drafts = FeedUsage::where('status', DocumentStatus::Draft)->count();
        $stats[] = Stat::make('Pemakaian menunggu posting', $drafts.' dokumen')
            ->color($drafts > 0 ? 'warning' : 'success')->icon('heroicon-o-clock');

        return $stats;
    }
}
