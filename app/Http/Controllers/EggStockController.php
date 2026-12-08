<?php

namespace App\Http\Controllers;

use App\Enums\EggGrade;
use App\Enums\EggMovementType;
use App\Models\EggMovement;
use App\Services\EggInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EggStockController extends Controller
{
    public function __construct(private EggInventoryService $inventory) {}

    public function index(Request $request): Response
    {
        $grade = EggGrade::tryFrom($request->string('grade')->toString());
        $stock = $this->inventory->stock();

        $movements = EggMovement::with(['production.house', 'sale.customer', 'creator'])
            ->when($grade, fn ($q) => $q->where('grade', $grade))
            ->orderByDesc('movement_date')->orderByDesc('id')
            ->paginate(25)->withQueryString()
            ->through(fn (EggMovement $m): array => [
                'id' => $m->id,
                'date' => $m->movement_date->toDateString(),
                'grade' => $m->grade->value,
                'grade_label' => $m->grade->label(),
                'type' => $m->type->value,
                'type_label' => $m->type->label(),
                'quantity' => $m->quantity,
                'link' => match (true) {
                    $m->production !== null => "/produksi-telur/{$m->production->id}",
                    $m->sale !== null => "/penjualan/{$m->sale->id}",
                    default => null,
                },
                'source' => match (true) {
                    $m->production !== null => "{$m->production->number}, {$m->production->house?->name}",
                    $m->sale !== null => "{$m->sale->number}, ".($m->sale->customer?->name ?? 'Pelanggan umum'),
                    default => null,
                },
                'notes' => $m->notes,
                'by' => $m->creator?->name,
            ]);

        return Inertia::render('Eggs/Stock/Index', [
            'stock' => collect(EggGrade::cases())->map(fn (EggGrade $g): array => [
                'value' => $g->value,
                'label' => $g->label(),
                'quantity' => $stock[$g->value],
            ]),
            'movements' => $movements,
            'grade' => $grade?->value ?? '',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Eggs/Stock/Form', [
            'grades' => EggGrade::options(),
            'types' => EggMovementType::manualOptions(),
            'stock' => $this->inventory->stock(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'movement_date' => ['required', 'date', 'before_or_equal:today'],
            'grade' => ['required', Rule::enum(EggGrade::class)],
            'type' => ['required', Rule::in(array_column(EggMovementType::manualOptions(), 'value'))],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['required', 'string', 'max:500'],
        ], [], [
            'movement_date' => 'tanggal',
            'type' => 'jenis',
            'quantity' => 'jumlah',
            'notes' => 'keterangan',
        ]);

        return $this->attempt(function () use ($data, $request) {
            $this->inventory->record(
                EggGrade::from($data['grade']),
                EggMovementType::from($data['type']),
                (int) $data['quantity'],
                $data['movement_date'],
                $data['notes'],
                $request->user(),
            );

            return redirect()->route('stok-telur.index');
        }, 'Pergerakan stok telur tercatat.');
    }
}
