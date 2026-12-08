<?php

namespace App\Http\Controllers;

use App\Models\FeedItem;
use App\Models\InventoryBatch;
use App\Services\FeedInventoryService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function __construct(private FeedInventoryService $inventory) {}

    public function index(): Response
    {
        $canSeeCosts = Gate::allows('lihat-biaya');

        $items = FeedItem::where('is_active', true)->orderBy('name')->get()->map(function (FeedItem $item) use ($canSeeCosts): array {
            $summary = $this->inventory->stockSummary($item);

            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'unit' => $item->unit,
                'quantity' => (float) $summary['quantity'],
                'min_stock' => (float) $item->min_stock,
                'value' => $canSeeCosts ? (float) $summary['value'] : null,
                'batches' => $item->openBatches()->count(),
                'is_low' => (float) $summary['quantity'] <= (float) $item->min_stock,
            ];
        });

        return Inertia::render('Stock/Index', [
            'items' => $items,
            'total_value' => $canSeeCosts ? $items->sum('value') : null,
        ]);
    }

    public function show(FeedItem $item): Response
    {
        $canSeeCosts = Gate::allows('lihat-biaya');
        $summary = $this->inventory->stockSummary($item);

        $batches = $item->batches()
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderBy('received_date')->orderBy('id')
            ->limit(50)->get()
            ->map(fn (InventoryBatch $b): array => [
                'id' => $b->id,
                'number' => $b->batch_number,
                'date' => $b->received_date->toDateString(),
                'quantity_in' => (float) $b->quantity_in,
                'remaining' => (float) $b->quantity_remaining,
                'unit_cost' => $canSeeCosts ? (float) $b->unit_cost : null,
                'status' => $b->status,
            ]);

        return Inertia::render('Stock/Show', [
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit,
                'quantity' => (float) $summary['quantity'],
                'value' => $canSeeCosts ? (float) $summary['value'] : null,
                'min_stock' => (float) $item->min_stock,
                'safety_stock' => (float) $item->safety_stock,
            ],
            'batches' => $batches,
        ]);
    }
}
