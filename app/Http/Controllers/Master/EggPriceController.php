<?php

namespace App\Http\Controllers\Master;

use App\Enums\EggGrade;
use App\Http\Controllers\Controller;
use App\Models\EggPrice;
use App\Services\EggSalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Harga jual per rak per grade. Harga baru ditambahkan dengan tanggal berlaku; yang lama tetap tersimpan. */
class EggPriceController extends Controller
{
    public function index(EggSalesService $sales): Response
    {
        $current = $sales->pricesOn(Carbon::today());

        return Inertia::render('Master/EggPrices/Index', [
            'current' => collect(EggGrade::saleable())->map(fn (EggGrade $g): array => [
                'value' => $g->value,
                'label' => $g->label(),
                'price' => $current[$g->value] !== null ? (float) $current[$g->value] : null,
            ]),
            'history' => EggPrice::with('creator')->orderByDesc('effective_date')->orderByDesc('id')->limit(50)->get()
                ->map(fn (EggPrice $p): array => [
                    'id' => $p->id,
                    'grade_label' => $p->grade->label(),
                    'price' => (float) $p->price_per_tray,
                    'effective_date' => $p->effective_date->toDateString(),
                    'is_future' => $p->effective_date->isAfter(Carbon::today()),
                    'by' => $p->creator?->name,
                    'notes' => $p->notes,
                ]),
            'grades' => collect(EggGrade::saleable())->map(fn (EggGrade $g): array => ['value' => $g->value, 'label' => $g->label()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'grade' => ['required', Rule::in(array_map(fn (EggGrade $g) => $g->value, EggGrade::saleable()))],
            'price_per_tray' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'effective_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['price_per_tray' => 'harga per rak', 'effective_date' => 'tanggal berlaku']);

        EggPrice::create([...$data, 'created_by' => $request->user()->id]);

        return back()->with('success', 'Harga baru tersimpan. Transaksi lama tetap memakai harga lamanya.');
    }
}
