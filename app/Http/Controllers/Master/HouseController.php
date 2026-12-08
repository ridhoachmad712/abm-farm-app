<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\House;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HouseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Houses/Index', [
            'houses' => House::with('activeCycles')->orderBy('code')->get()->map(fn (House $h): array => [
                'id' => $h->id,
                'code' => $h->code,
                'name' => $h->name,
                'capacity' => $h->capacity,
                'is_active' => $h->is_active,
                'population' => $h->activeCycles->sum(fn ($c): int => $c->currentPopulation()),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Houses/Form', ['house' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        House::create($this->validated($request));

        return redirect()->route('master.kandang.index')->with('success', 'Kandang ditambahkan.');
    }

    public function edit(House $house): Response
    {
        return Inertia::render('Master/Houses/Form', ['house' => $house->only(['id', 'code', 'name', 'capacity', 'is_active', 'notes'])]);
    }

    public function update(Request $request, House $house): RedirectResponse
    {
        $house->update($this->validated($request, $house));

        return redirect()->route('master.kandang.index')->with('success', 'Kandang diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?House $house = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('houses', 'code')->ignore($house?->id)],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
