<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\FlockMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FlockMovementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(MovementType::class)],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date'],
        ]);

        $movements = FlockMovement::with(['flockCycle.house', 'creator'])
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('movement_date', '>=', $d))
            ->when($filters['until'] ?? null, fn ($q, $d) => $q->whereDate('movement_date', '<=', $d))
            ->orderByDesc('movement_date')->orderByDesc('id')
            ->paginate(30)->withQueryString()
            ->through(fn (FlockMovement $m): array => [
                'id' => $m->id,
                'date' => $m->movement_date->toDateString(),
                'cycle_id' => $m->flock_cycle_id,
                'cycle' => $m->flockCycle->code,
                'house' => $m->flockCycle->house?->name,
                'type_label' => $m->type->label(),
                'color' => $m->type->color(),
                'sign' => $m->type->sign(),
                'quantity' => $m->quantity,
                'cause' => $m->cause,
                'by' => $m->creator?->name,
            ]);

        $types = [];
        foreach (MovementType::cases() as $t) {
            $types[$t->value] = $t->label();
        }

        return Inertia::render('Movements/Index', [
            'movements' => $movements,
            'filters' => $filters,
            'types' => $types,
        ]);
    }
}
