<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Vendors/Index', [
            'vendors' => Vendor::orderBy('name')->get(['id', 'name', 'phone', 'address', 'is_active']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Vendors/Form', ['vendor' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Vendor::create($this->validated($request));

        return redirect()->route('master.vendor.index')->with('success', 'Vendor ditambahkan.');
    }

    public function edit(Vendor $vendor): Response
    {
        return Inertia::render('Master/Vendors/Form', ['vendor' => $vendor->only(['id', 'name', 'phone', 'address', 'is_active', 'notes'])]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $vendor->update($this->validated($request));

        return redirect()->route('master.vendor.index')->with('success', 'Vendor diperbarui.');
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
