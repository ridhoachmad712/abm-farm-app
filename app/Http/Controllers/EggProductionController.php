<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\EggGrade;
use App\Models\EggProduction;
use App\Models\House;
use App\Services\EggInventoryService;
use App\Services\FeedTargetCalculator;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EggProductionController extends Controller
{
    public function __construct(
        private EggInventoryService $inventory,
        private FeedTargetCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $productions = EggProduction::with('house')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('production_date')->orderByDesc('id')
            ->paginate(20)->withQueryString()
            ->through(fn (EggProduction $p): array => [
                'id' => $p->id,
                'number' => $p->number,
                'date' => $p->production_date->toDateString(),
                'house' => $p->house->name,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'total' => $p->total(),
                'cracked' => $p->cracked,
            ]);

        return Inertia::render('Eggs/Productions/Index', ['productions' => $productions, 'status' => $status]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Eggs/Productions/Form', [
            'production' => null,
            'defaults' => ['house_id' => $request->integer('house_id') ?: null],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $production = EggProduction::create([
            ...$data,
            'number' => DocumentNumber::next('PRT', 'egg_productions', Carbon::parse($data['production_date'])),
            'status' => DocumentStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('produksi-telur.show', $production)->with('success', 'Laporan produksi tersimpan sebagai draft.');
    }

    public function show(EggProduction $production): Response
    {
        $production->load('house');
        $previous = EggProduction::where('house_id', $production->house_id)
            ->whereDate('production_date', $production->production_date->copy()->subDay())
            ->where('status', '!=', DocumentStatus::Cancelled)
            ->first();

        return Inertia::render('Eggs/Productions/Show', [
            'production' => [
                'id' => $production->id,
                'number' => $production->number,
                'date' => $production->production_date->toDateString(),
                'house' => $production->house->name,
                'population' => $production->population_snapshot,
                'grades' => collect(EggGrade::cases())->map(fn (EggGrade $g): array => [
                    'value' => $g->value,
                    'label' => $g->label(),
                    'quantity' => $production->quantityOf($g),
                ]),
                'total' => $production->total(),
                'saleable' => $production->saleable(),
                'previous_total' => $previous?->total(),
                'status' => $production->status->value,
                'status_label' => $production->status->label(),
                'posted_at' => $production->posted_at?->format('d/m/Y H:i'),
                'cancel_reason' => $production->cancel_reason,
                'notes' => $production->notes,
            ],
            'permissions' => [
                'edit' => $production->isDraft() && Gate::allows('kelola-produksi-telur'),
                'post' => $production->isDraft() && Gate::allows('posting-produksi-telur'),
                'cancel' => $this->canCancel($production),
            ],
        ]);
    }

    public function edit(EggProduction $production): Response
    {
        abort_unless($production->isDraft(), 403, 'Laporan yang sudah diposting tidak dapat diubah.');

        return Inertia::render('Eggs/Productions/Form', [
            'production' => [
                'id' => $production->id,
                'number' => $production->number,
                'production_date' => $production->production_date->toDateString(),
                'house_id' => $production->house_id,
                'grade_a' => $production->grade_a,
                'grade_b' => $production->grade_b,
                'grade_c' => $production->grade_c,
                'cracked' => $production->cracked,
                'notes' => $production->notes,
            ],
            'defaults' => [],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, EggProduction $production): RedirectResponse
    {
        abort_unless($production->isDraft(), 403);
        $production->update($this->validated($request, $production));

        return redirect()->route('produksi-telur.show', $production)->with('success', 'Draft produksi diperbarui.');
    }

    public function post(Request $request, EggProduction $production): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->inventory->postProduction($production, $request->user()),
            'Produksi diposting. Stok telur bertambah sesuai grade.',
        );
    }

    public function cancel(Request $request, EggProduction $production): RedirectResponse
    {
        abort_unless($this->canCancel($production), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->attempt(
            fn () => $this->inventory->cancelProduction($production, $data['reason'], $request->user()),
            'Laporan produksi dibatalkan.',
        );
    }

    private function canCancel(EggProduction $production): bool
    {
        return match ($production->status) {
            DocumentStatus::Draft => Gate::allows('kelola-produksi-telur'),
            DocumentStatus::Posted => Gate::allows('batal-produksi-telur-diposting'),
            DocumentStatus::Cancelled => false,
        };
    }

    /**
     * Satu laporan per kandang per tanggal. Populasi acuan dihitung di server.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?EggProduction $current = null): array
    {
        $data = $request->validate([
            'production_date' => ['required', 'date', 'before_or_equal:today'],
            'house_id' => ['required', Rule::exists('houses', 'id')],
            'grade_a' => ['required', 'integer', 'min:0', 'max:1000000'],
            'grade_b' => ['required', 'integer', 'min:0', 'max:1000000'],
            'grade_c' => ['required', 'integer', 'min:0', 'max:1000000'],
            'cracked' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'production_date' => 'tanggal',
            'house_id' => 'kandang',
            'grade_a' => 'Grade A',
            'grade_b' => 'Grade B',
            'grade_c' => 'Grade C',
            'cracked' => 'telur pecah',
        ]);

        if ((int) $data['grade_a'] + (int) $data['grade_b'] + (int) $data['grade_c'] + (int) $data['cracked'] <= 0) {
            throw ValidationException::withMessages(['grade_a' => 'Isi jumlah telur minimal pada satu grade.']);
        }

        $date = Carbon::parse($data['production_date']);
        $duplicate = EggProduction::where('house_id', $data['house_id'])
            ->whereDate('production_date', $date)
            ->where('status', '!=', DocumentStatus::Cancelled)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->first();
        if ($duplicate) {
            throw ValidationException::withMessages(['production_date' => "Kandang ini sudah punya laporan produksi pada tanggal tersebut ({$duplicate->number})."]);
        }

        $data['population_snapshot'] = $this->calculator->populationForHouse(House::findOrFail($data['house_id']), $date);

        return $data;
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        $recent = EggProduction::where('status', '!=', DocumentStatus::Cancelled)
            ->whereDate('production_date', '>=', Carbon::today()->subDays(14))
            ->get()
            ->map(fn (EggProduction $p): array => [
                'id' => $p->id,
                'house_id' => $p->house_id,
                'date' => $p->production_date->toDateString(),
                'total' => $p->total(),
            ]);

        return [
            'houses' => House::where('is_active', true)->orderBy('code')->get()->map(fn (House $h): array => [
                'id' => $h->id,
                'name' => $h->name,
                'population' => $this->calculator->populationForHouse($h, Carbon::today()),
            ]),
            'recent' => $recent,
        ];
    }
}
