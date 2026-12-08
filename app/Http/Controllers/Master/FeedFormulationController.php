<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\FeedFormulation;
use App\Models\FeedFormulationLine;
use App\Models\FeedItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;

class FeedFormulationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Formulations/Index', [
            'formulations' => FeedFormulation::with('lines.feedItem')->orderByDesc('is_active')->orderBy('name')->get()
                ->map(fn (FeedFormulation $f): array => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'phase' => $f->phase,
                    'min_age_weeks' => $f->min_age_weeks,
                    'max_age_weeks' => $f->max_age_weeks,
                    'grams_per_bird' => (float) $f->grams_per_bird,
                    'version' => $f->version,
                    'is_active' => $f->is_active,
                    'effective_date' => $f->effective_date->toDateString(),
                    'lines' => $f->lines->map(fn (FeedFormulationLine $l): array => [
                        'item' => $l->feedItem->name,
                        'percentage' => (float) $l->percentage,
                    ]),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Formulations/Form', ['formulation' => null, 'items' => $this->items()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data): void {
            $f = FeedFormulation::create(collect($data)->except('lines')->all());
            $f->lines()->createMany($data['lines']);
        });

        return redirect()->route('master.formulasi.index')->with('success', 'Formulasi ditambahkan.');
    }

    public function edit(FeedFormulation $formulation): Response
    {
        $formulation->load('lines');

        return Inertia::render('Master/Formulations/Form', [
            'formulation' => [
                ...$formulation->only(['id', 'name', 'phase', 'min_age_weeks', 'max_age_weeks', 'version', 'is_active', 'notes']),
                'grams_per_bird' => (float) $formulation->grams_per_bird,
                'effective_date' => $formulation->effective_date->toDateString(),
                'lines' => $formulation->lines->map(fn (FeedFormulationLine $l): array => [
                    'feed_item_id' => $l->feed_item_id,
                    'percentage' => (float) $l->percentage,
                ]),
            ],
            'items' => $this->items(),
        ]);
    }

    public function update(Request $request, FeedFormulation $formulation): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($formulation, $data): void {
            $formulation->update(collect($data)->except('lines')->all());
            $formulation->lines()->delete();
            $formulation->lines()->createMany($data['lines']);
        });

        return redirect()->route('master.formulasi.index')->with('success', 'Formulasi diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'phase' => ['nullable', 'string', 'max:100'],
            'min_age_weeks' => ['nullable', 'integer', 'min:0'],
            'max_age_weeks' => ['nullable', 'integer', 'min:0', 'gte:min_age_weeks'],
            'grams_per_bird' => ['required', 'numeric', 'gt:0'],
            'effective_date' => ['required', 'date'],
            'version' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.feed_item_id' => ['required', 'distinct', Rule::exists('feed_items', 'id')],
            'lines.*.percentage' => ['required', 'numeric', 'gt:0', 'max:100'],
        ], [], [
            'lines.*.feed_item_id' => 'bahan',
            'lines.*.percentage' => 'persentase',
            'grams_per_bird' => 'gram per ekor',
        ]);

        $validator->after(function (Validator $v) use ($request): void {
            $total = round(collect($request->input('lines', []))->sum(fn ($l) => (float) ($l['percentage'] ?? 0)), 3);
            if (abs($total - 100) > 0.001) {
                $v->errors()->add('lines', 'Total komposisi harus 100%. Saat ini '.number_format($total, 3, ',', '.').'%.');
            }
        });

        return $validator->validate();
    }

    /** @return Collection<int, FeedItem> */
    private function items(): Collection
    {
        return FeedItem::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
