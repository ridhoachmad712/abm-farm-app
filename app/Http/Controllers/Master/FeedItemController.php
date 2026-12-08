<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\FeedItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeedItemController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/FeedItems/Index', [
            'items' => FeedItem::orderBy('name')->get()->map(fn (FeedItem $i): array => [
                'id' => $i->id,
                'name' => $i->name,
                'code' => $i->code,
                'category' => $i->category,
                'unit' => $i->unit,
                'min_stock' => (float) $i->min_stock,
                'is_active' => $i->is_active,
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/FeedItems/Form', ['item' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        FeedItem::create($this->validated($request));

        return redirect()->route('master.bahan.index')->with('success', 'Bahan pakan ditambahkan.');
    }

    public function edit(FeedItem $item): Response
    {
        return Inertia::render('Master/FeedItems/Form', ['item' => [
            ...$item->only(['id', 'name', 'code', 'category', 'unit', 'is_active']),
            'min_stock' => (float) $item->min_stock,
            'safety_stock' => (float) $item->safety_stock,
        ]]);
    }

    public function update(Request $request, FeedItem $item): RedirectResponse
    {
        $item->update($this->validated($request, $item));

        return redirect()->route('master.bahan.index')->with('success', 'Bahan pakan diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?FeedItem $item = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('feed_items', 'code')->ignore($item?->id)],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:10'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'safety_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);
    }
}
