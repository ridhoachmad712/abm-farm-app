<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Enums\MovementType;
use App\Models\EggProduction;
use App\Models\EggSale;
use App\Models\EggSalePayment;
use App\Models\FeedItem;
use App\Models\FeedReceipt;
use App\Models\FeedUsage;
use App\Models\FlockCycle;
use App\Models\FlockMovement;
use App\Models\House;
use App\Services\EggInventoryService;
use App\Services\FeedInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FeedInventoryService $inventory, EggInventoryService $eggInventory): Response
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $canSeeCosts = Gate::allows('lihat-biaya');

        $cycles = FlockCycle::with('house')->where('status', 'aktif')->get();

        $items = FeedItem::where('is_active', true)->orderBy('name')->get()->map(function (FeedItem $item) use ($inventory, $canSeeCosts): array {
            $summary = $inventory->stockSummary($item);

            return [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit,
                'quantity' => (float) $summary['quantity'],
                'min_stock' => (float) $item->min_stock,
                'value' => $canSeeCosts ? (float) $summary['value'] : null,
                'is_low' => (float) $summary['quantity'] <= (float) $item->min_stock,
            ];
        });

        $reportedHouseIds = FeedUsage::whereDate('usage_date', $today)
            ->where('status', '!=', DocumentStatus::Cancelled)
            ->pluck('house_id')->filter()->unique();

        $activeHouses = House::where('is_active', true)->whereHas('activeCycles')->orderBy('code')->get();
        $housesToReport = $activeHouses->map(fn (House $h): array => [
            'id' => $h->id,
            'name' => $h->name,
            'reported' => $reportedHouseIds->contains($h->id),
        ]);

        $productionsToday = EggProduction::whereDate('production_date', $today)->where('status', '!=', DocumentStatus::Cancelled)->get();
        $productionYesterday = EggProduction::whereDate('production_date', $today->copy()->subDay())->where('status', '!=', DocumentStatus::Cancelled)->get();
        $eggStock = $eggInventory->stock();

        return Inertia::render('Dashboard', [
            'today' => $today->toDateString(),
            'population' => [
                'total' => $cycles->sum(fn (FlockCycle $c): int => $c->currentPopulation()),
                'cycles' => $cycles->count(),
                'dead_today' => (int) FlockMovement::where('type', MovementType::Mati)->whereDate('movement_date', $today)->sum('quantity'),
                'dead_month' => (int) FlockMovement::where('type', MovementType::Mati)->whereBetween('movement_date', [$monthStart, $today])->sum('quantity'),
            ],
            'feed' => [
                'items' => $items,
                'low_count' => $items->where('is_low', true)->count(),
                'stock_value' => $canSeeCosts ? $items->sum('value') : null,
                'cost_month' => $canSeeCosts
                    ? (float) FeedUsage::where('status', DocumentStatus::Posted)->whereBetween('usage_date', [$monthStart, $today])->sum('total_cost')
                    : null,
            ],
            'pending' => [
                'usages' => FeedUsage::where('status', DocumentStatus::Draft)->count(),
                'receipts' => FeedReceipt::where('status', DocumentStatus::Draft)->count(),
            ],
            'housesToReport' => $housesToReport,
            'sales' => Gate::allows('lihat-penjualan') ? $this->salesSummary($monthStart, $today) : null,
            'eggs' => [
                'today' => $productionsToday->sum(fn (EggProduction $p): int => $p->total()),
                'yesterday' => $productionYesterday->sum(fn (EggProduction $p): int => $p->total()),
                'pending' => EggProduction::where('status', DocumentStatus::Draft)->count(),
                'stock' => collect(EggGrade::cases())->map(fn (EggGrade $g): array => [
                    'value' => $g->value,
                    'label' => $g->label(),
                    'quantity' => $eggStock[$g->value],
                ]),
                'houses' => $activeHouses->map(fn (House $h): array => [
                    'id' => $h->id,
                    'name' => $h->name,
                    'reported' => $productionsToday->contains('house_id', $h->id),
                ]),
            ],
        ]);
    }

    /**
     * Nilai penjualan, uang diterima, dan piutang dipisahkan (penjualan kredit bukan kas masuk).
     *
     * @return array<string, float|int>
     */
    private function salesSummary(Carbon $monthStart, Carbon $today): array
    {
        $posted = EggSale::where('status', DocumentStatus::Posted);

        return [
            'month_total' => (float) (clone $posted)->whereBetween('sale_date', [$monthStart, $today])->sum('total'),
            'month_received' => (float) EggSalePayment::whereBetween('paid_date', [$monthStart, $today])
                ->whereHas('sale', fn ($q) => $q->where('status', DocumentStatus::Posted))->sum('amount'),
            'receivable' => (float) (clone $posted)->sum(DB::raw('total - amount_paid')),
            'overdue' => (clone $posted)->whereColumn('amount_paid', '<', 'total')->whereDate('due_date', '<', $today)->count(),
            'drafts' => EggSale::where('status', DocumentStatus::Draft)->count(),
        ];
    }
}
