<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\FlockCycle;
use App\Models\FlockMovement;
use App\Models\House;
use App\Models\Vendor;
use App\Services\PopulationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FlockCycleController extends Controller
{
    public function __construct(private PopulationService $population) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status', 'aktif')->toString();

        $cycles = FlockCycle::with('house')
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByDesc('checkin_date')
            ->get()
            ->map(fn (FlockCycle $c): array => $this->summary($c));

        return Inertia::render('Cycles/Index', ['cycles' => $cycles, 'status' => $status]);
    }

    public function create(): Response
    {
        return Inertia::render('Cycles/Form', [
            'cycle' => null,
            'houses' => House::where('is_active', true)->orderBy('code')->get(['id', 'name']),
            'vendors' => Vendor::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:flock_cycles,code'],
            'house_id' => ['required', Rule::exists('houses', 'id')->where('is_active', true)],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'strain' => ['nullable', 'string', 'max:100'],
            'hatch_date' => ['required', 'date', 'before_or_equal:today'],
            'checkin_date' => ['required', 'date', 'after_or_equal:hatch_date', 'before_or_equal:today'],
            'initial_population' => ['required', 'integer', 'min:1'],
            'price_per_bird' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! Gate::allows('lihat-biaya')) {
            unset($data['price_per_bird']);
        }

        return $this->attempt(function () use ($data, $request): RedirectResponse {
            $cycle = $this->population->checkIn($data, $request->user());

            return redirect()->route('siklus.show', $cycle);
        }, 'Check-in ayam tersimpan.');
    }

    public function show(FlockCycle $cycle): Response
    {
        $cycle->load(['house', 'vendor']);

        $movements = $cycle->movements()
            ->with(['relatedFlockCycle', 'creator'])
            ->orderByDesc('movement_date')->orderByDesc('id')
            ->paginate(25)
            ->through(fn (FlockMovement $m): array => [
                'id' => $m->id,
                'date' => $m->movement_date->toDateString(),
                'type' => $m->type->value,
                'type_label' => $m->type->label(),
                'color' => $m->type->color(),
                'sign' => $m->type->sign(),
                'quantity' => $m->quantity,
                'detail' => collect([
                    $m->cause,
                    $m->buyer ? 'Pembeli: '.$m->buyer : null,
                    $m->unit_price ? 'Rp'.number_format((float) $m->unit_price, 0, ',', '.').'/ekor' : null,
                    $m->relatedFlockCycle ? ($m->type === MovementType::PindahKeluar ? 'ke ' : 'dari ').$m->relatedFlockCycle->code : null,
                    $m->notes,
                ])->filter()->implode(' · '),
                'by' => $m->creator?->name,
            ]);

        return Inertia::render('Cycles/Show', [
            'cycle' => [
                ...$this->summary($cycle),
                'strain' => $cycle->strain,
                'vendor' => $cycle->vendor?->name,
                'hatch_date' => $cycle->hatch_date->toDateString(),
                'checkin_date' => $cycle->checkin_date->toDateString(),
                'age_days' => $cycle->ageInDays(),
                'culled' => (int) $cycle->movements()->where('type', MovementType::Afkir)->sum('quantity'),
                'price_per_bird' => Gate::allows('lihat-biaya') ? $cycle->price_per_bird : null,
                'notes' => $cycle->notes,
            ],
            'movements' => $movements,
            'movementTypes' => MovementType::manualOptions(),
            'transferTargets' => FlockCycle::with('house')->where('status', 'aktif')->whereKeyNot($cycle->id)->get()
                ->map(fn (FlockCycle $c): array => ['id' => $c->id, 'label' => $c->label]),
        ]);
    }

    public function edit(FlockCycle $cycle): Response
    {
        abort_if($cycle->status !== 'aktif', 403, 'Siklus yang selesai tidak dapat diubah.');

        return Inertia::render('Cycles/Form', [
            'cycle' => [
                'id' => $cycle->id,
                'code' => $cycle->code,
                'house_id' => $cycle->house_id,
                'vendor_id' => $cycle->vendor_id,
                'strain' => $cycle->strain,
                'hatch_date' => $cycle->hatch_date->toDateString(),
                'checkin_date' => $cycle->checkin_date->toDateString(),
                'initial_population' => $cycle->initial_population,
                'price_per_bird' => Gate::allows('lihat-biaya') ? $cycle->price_per_bird : null,
                'notes' => $cycle->notes,
            ],
            'houses' => House::orderBy('code')->get(['id', 'name']),
            'vendors' => Vendor::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Hanya data pelengkap; jumlah, kandang dan tanggal dikoreksi lewat mutasi. */
    public function update(Request $request, FlockCycle $cycle): RedirectResponse
    {
        abort_if($cycle->status !== 'aktif', 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('flock_cycles', 'code')->ignore($cycle->id)],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'strain' => ['nullable', 'string', 'max:100'],
            'price_per_bird' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! Gate::allows('lihat-biaya')) {
            unset($data['price_per_bird']);
        }
        $cycle->update($data);

        return redirect()->route('siklus.show', $cycle)->with('success', 'Data siklus diperbarui.');
    }

    public function recordMovement(Request $request, FlockCycle $cycle): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(MovementType::manualOptions()))],
            'movement_date' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1'],
            'cause' => ['nullable', 'string', 'max:255'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'buyer' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $type = MovementType::from($data['type']);
        $extra = array_filter([
            'cause' => $type === MovementType::Mati ? ($data['cause'] ?? null) : null,
            'unit_price' => $type === MovementType::Afkir ? ($data['unit_price'] ?? null) : null,
            'buyer' => $type === MovementType::Afkir ? ($data['buyer'] ?? null) : null,
            'notes' => $data['notes'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return $this->attempt(
            fn () => $this->population->recordReduction($cycle, $type, (int) $data['quantity'], $data['movement_date'], $extra, $request->user()),
            $type->label().' '.$data['quantity'].' ekor tercatat.',
        );
    }

    public function transfer(Request $request, FlockCycle $cycle): RedirectResponse
    {
        $data = $request->validate([
            'to_cycle_id' => ['required', 'exists:flock_cycles,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->attempt(
            fn () => $this->population->transfer($cycle, FlockCycle::findOrFail($data['to_cycle_id']), (int) $data['quantity'], $data['date'], $data['notes'] ?? null, $request->user()),
            'Perpindahan '.$data['quantity'].' ekor tercatat.',
        );
    }

    public function close(FlockCycle $cycle): RedirectResponse
    {
        if ($cycle->status !== 'aktif') {
            return back()->with('error', 'Siklus sudah selesai.');
        }
        if (($pop = $cycle->currentPopulation()) > 0) {
            return back()->with('error', "Populasi masih {$pop} ekor. Catat afkir atau perpindahan terlebih dahulu.");
        }
        $cycle->update(['status' => 'selesai']);

        return back()->with('success', 'Siklus diselesaikan.');
    }

    /** @return array<string, mixed> */
    private function summary(FlockCycle $c): array
    {
        $dead = (int) $c->movements()->where('type', MovementType::Mati)->sum('quantity');
        $base = (int) $c->movements()->whereIn('type', [MovementType::Masuk, MovementType::PindahMasuk])->sum('quantity');

        return [
            'id' => $c->id,
            'code' => $c->code,
            'house' => $c->house?->name,
            'status' => $c->status,
            'age_weeks' => $c->ageInWeeks(),
            'initial_population' => $c->initial_population,
            'population' => $c->currentPopulation(),
            'dead' => $dead,
            'mortality_pct' => $base > 0 ? round($dead / $base * 100, 2) : 0,
        ];
    }
}
