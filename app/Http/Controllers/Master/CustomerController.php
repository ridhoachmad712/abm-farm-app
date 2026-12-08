<?php

namespace App\Http\Controllers\Master;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\EggSale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        $balances = EggSale::where('status', DocumentStatus::Posted)
            ->selectRaw('customer_id, SUM(total - amount_paid) as balance')
            ->groupBy('customer_id')
            ->pluck('balance', 'customer_id');

        return Inertia::render('Master/Customers/Index', [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'address', 'is_active'])
                ->map(fn (Customer $c): array => [...$c->toArray(), 'balance' => (float) ($balances[$c->id] ?? 0)]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Customers/Form', ['customer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::create($this->validated($request));

        return redirect()->route('master.pelanggan.index')->with('success', 'Pelanggan ditambahkan.');
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('Master/Customers/Form', ['customer' => $customer->only(['id', 'name', 'phone', 'address', 'is_active', 'notes'])]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request));

        return redirect()->route('master.pelanggan.index')->with('success', 'Pelanggan diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
