<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\FeedFormulation;
use App\Models\FeedItem;
use App\Models\FeedUsage;
use App\Models\FeedUsageAllocation;
use App\Models\FeedUsageLine;
use App\Models\FlockCycle;
use App\Models\House;
use App\Services\FeedInventoryService;
use App\Services\FeedTargetCalculator;
use App\Support\DocumentNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FeedUsageController extends Controller
{
    public function __construct(
        private FeedInventoryService $inventory,
        private FeedTargetCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $canSeeCosts = Gate::allows('lihat-biaya');

        $usages = FeedUsage::with(['house', 'lines'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('usage_date')->orderByDesc('id')
            ->paginate(20)->withQueryString()
            ->through(fn (FeedUsage $u): array => [
                'id' => $u->id,
                'number' => $u->number,
                'date' => $u->usage_date->toDateString(),
                'house' => $u->house?->name,
                'status' => $u->status->value,
                'status_label' => $u->status->label(),
                'total_kg' => (float) $u->lines->sum('actual_quantity'),
                'total_cost' => $canSeeCosts && $u->status === DocumentStatus::Posted ? (float) $u->total_cost : null,
            ]);

        return Inertia::render('Usages/Index', ['usages' => $usages, 'status' => $status]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Usages/Form', [
            'usage' => null,
            'defaults' => [
                'house_id' => $request->integer('house_id') ?: null,
            ],
            ...$this->formOptions(),
        ]);
    }

    /** Hitung target pakan (JSON) untuk ditampilkan di form sebelum disimpan. */
    public function target(Request $request): JsonResponse
    {
        $data = $request->validate([
            'usage_date' => ['required', 'date'],
            'house_id' => ['nullable', 'exists:houses,id'],
            'feed_formulation_id' => ['nullable', 'exists:feed_formulations,id'],
        ]);
        $date = Carbon::parse($data['usage_date']);
        $houseId = $data['house_id'] ?? null;
        $population = $this->population($houseId, $date);

        $formulation = isset($data['feed_formulation_id'])
            ? FeedFormulation::find($data['feed_formulation_id'])
            : $this->suggestFormulation($houseId, $date);

        $result = $formulation ? $this->calculator->calculate($population, $formulation) : null;

        return response()->json([
            'population' => $population,
            'formulation' => $formulation ? [
                'id' => $formulation->id,
                'name' => $formulation->name,
                'grams_per_bird' => (float) $formulation->grams_per_bird,
            ] : null,
            'total_kg' => $result ? (float) $result['total_kg'] : null,
            'lines' => $result ? array_map(fn (array $l): array => [
                'feed_item_id' => $l['feed_item_id'],
                'target_quantity' => (float) $l['target_quantity'],
            ], $result['lines']) : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $usage = DB::transaction(function () use ($data, $request): FeedUsage {
            $usage = FeedUsage::create([
                ...collect($data)->except('lines')->all(),
                'number' => DocumentNumber::next('PMK', 'feed_usages', Carbon::parse($data['usage_date'])),
                'status' => DocumentStatus::Draft,
                'created_by' => $request->user()->id,
            ]);
            $usage->lines()->createMany($data['lines']);

            return $usage;
        });

        return redirect()->route('pemakaian.show', $usage)->with('success', 'Laporan pemakaian tersimpan sebagai draft.');
    }

    public function show(FeedUsage $usage): Response
    {
        $usage->load(['house', 'formulation', 'lines.feedItem', 'lines.allocations.batch']);
        $canSeeCosts = Gate::allows('lihat-biaya');

        return Inertia::render('Usages/Show', [
            'usage' => [
                'id' => $usage->id,
                'number' => $usage->number,
                'date' => $usage->usage_date->toDateString(),
                'house' => $usage->house?->name,
                'formulation' => $usage->formulation?->name,
                'population' => $usage->population_snapshot,
                'status' => $usage->status->value,
                'status_label' => $usage->status->label(),
                'total_cost' => $canSeeCosts ? (float) $usage->total_cost : null,
                'posted_at' => $usage->posted_at?->format('d/m/Y H:i'),
                'cancel_reason' => $usage->cancel_reason,
                'notes' => $usage->notes,
                'lines' => $usage->lines->map(fn (FeedUsageLine $l): array => [
                    'id' => $l->id,
                    'item' => $l->feedItem->name,
                    'unit' => $l->feedItem->unit,
                    'target' => $l->target_quantity !== null ? (float) $l->target_quantity : null,
                    'actual' => (float) $l->actual_quantity,
                    'variance_pct' => $l->variancePercent(),
                    'variance_note' => $l->variance_note,
                    'cost' => $canSeeCosts ? (float) $l->total_cost : null,
                    'allocations' => $canSeeCosts ? $l->allocations->map(fn (FeedUsageAllocation $a): array => [
                        'batch' => $a->batch->batch_number,
                        'quantity' => (float) $a->quantity,
                        'unit_cost' => (float) $a->unit_cost,
                        'cost' => (float) $a->cost,
                    ]) : [],
                ]),
            ],
            'tolerance' => (float) config('farm.feed_variance_tolerance'),
            'permissions' => [
                'edit' => $usage->isDraft() && Gate::allows('kelola-pemakaian'),
                'post' => $usage->isDraft() && Gate::allows('posting-pemakaian'),
                'cancel' => $this->canCancel($usage),
            ],
        ]);
    }

    public function edit(FeedUsage $usage): Response
    {
        abort_unless($usage->isDraft(), 403, 'Dokumen yang sudah diposting tidak dapat diubah.');
        $usage->load('lines');

        return Inertia::render('Usages/Form', [
            'usage' => [
                'id' => $usage->id,
                'number' => $usage->number,
                'usage_date' => $usage->usage_date->toDateString(),
                'house_id' => $usage->house_id,
                'feed_formulation_id' => $usage->feed_formulation_id,
                'population' => $usage->population_snapshot,
                'notes' => $usage->notes,
                'lines' => $usage->lines->map(fn (FeedUsageLine $l): array => [
                    'feed_item_id' => $l->feed_item_id,
                    'target_quantity' => $l->target_quantity !== null ? (float) $l->target_quantity : null,
                    'actual_quantity' => (float) $l->actual_quantity,
                    'variance_note' => $l->variance_note,
                ]),
            ],
            'defaults' => [],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, FeedUsage $usage): RedirectResponse
    {
        abort_unless($usage->isDraft(), 403);
        $data = $this->validated($request);

        DB::transaction(function () use ($usage, $data): void {
            $usage->update(collect($data)->except('lines')->all());
            $usage->lines()->delete();
            $usage->lines()->createMany($data['lines']);
        });

        return redirect()->route('pemakaian.show', $usage)->with('success', 'Draft pemakaian diperbarui.');
    }

    public function post(Request $request, FeedUsage $usage): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->inventory->postUsage($usage, $request->user()),
            'Pemakaian diposting. Stok dikurangi dengan metode FIFO.',
        );
    }

    public function cancel(Request $request, FeedUsage $usage): RedirectResponse
    {
        abort_unless($this->canCancel($usage), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->attempt(
            fn () => $this->inventory->cancelUsage($usage, $data['reason'], $request->user()),
            'Pemakaian dibatalkan. Stok dikembalikan ke batch asal.',
        );
    }

    private function canCancel(FeedUsage $usage): bool
    {
        return match ($usage->status) {
            DocumentStatus::Draft => Gate::allows('kelola-pemakaian'),
            DocumentStatus::Posted => Gate::allows('batal-pemakaian-diposting'),
            DocumentStatus::Cancelled => false,
        };
    }

    /**
     * Populasi acuan dan target dihitung ulang di server, bukan dipercaya dari form.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'usage_date' => ['required', 'date', 'before_or_equal:today'],
            'house_id' => ['nullable', Rule::exists('houses', 'id')],
            'feed_formulation_id' => ['nullable', Rule::exists('feed_formulations', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.feed_item_id' => ['required', 'distinct', Rule::exists('feed_items', 'id')],
            'lines.*.actual_quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.variance_note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'lines.*.feed_item_id' => 'bahan',
            'lines.*.actual_quantity' => 'jumlah aktual',
            'lines.*.variance_note' => 'keterangan selisih',
        ]);

        $date = Carbon::parse($data['usage_date']);
        $houseId = $data['house_id'] ?? null;
        $population = $this->population($houseId, $date);
        $data['population_snapshot'] = $population;

        $targets = [];
        if ($formulation = FeedFormulation::find($data['feed_formulation_id'] ?? null)) {
            foreach ($this->calculator->calculate($population, $formulation)['lines'] as $l) {
                $targets[$l['feed_item_id']] = $l['target_quantity'];
            }
        }

        $tolerance = (float) config('farm.feed_variance_tolerance');
        $errors = [];
        foreach ($data['lines'] as $i => &$line) {
            $target = $targets[(int) $line['feed_item_id']] ?? null;
            $line['target_quantity'] = $target;
            if ($target !== null && (float) $target > 0) {
                $variance = ((float) $line['actual_quantity'] - (float) $target) / (float) $target * 100;
                if (abs($variance) > $tolerance && blank($line['variance_note'] ?? null)) {
                    $errors["lines.{$i}.variance_note"] = sprintf('Selisih %s%% melebihi toleransi %s%%. Isi keterangan.', number_format($variance, 2, ',', '.'), number_format($tolerance, 0));
                }
            }
        }
        unset($line);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    private function population(?int $houseId, Carbon $date): int
    {
        return $houseId
            ? $this->calculator->populationForHouse(House::findOrFail($houseId), $date)
            : FlockCycle::where('status', 'aktif')->get()->sum(fn (FlockCycle $c): int => $c->populationAt($date));
    }

    private function suggestFormulation(?int $houseId, Carbon $date): ?FeedFormulation
    {
        $cycle = FlockCycle::where('status', 'aktif')
            ->when($houseId, fn ($q) => $q->where('house_id', $houseId))
            ->orderBy('hatch_date')->first();

        return $cycle ? $this->calculator->suggestFormulation($cycle->ageInWeeks($date), $date) : null;
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'houses' => House::where('is_active', true)->orderBy('code')->get(['id', 'name']),
            'formulations' => FeedFormulation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'version', 'grams_per_bird']),
            'items' => FeedItem::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit']),
            'tolerance' => (float) config('farm.feed_variance_tolerance'),
        ];
    }
}
