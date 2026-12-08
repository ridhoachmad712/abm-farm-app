<?php

namespace App\Http\Controllers\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Users/Index', [
            'users' => User::with('roles')->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_active' => $u->is_active,
                'roles' => $u->roles->map(fn ($r) => Role::tryFrom($r->name)?->label() ?? $r->name),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Master/Users/Form', ['user' => null, 'roles' => Role::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data): void {
            $user = User::create(collect($data)->except('roles')->all());
            $user->syncRoles($data['roles']);
        });

        return redirect()->route('master.pengguna.index')->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Master/Users/Form', [
            'user' => [
                ...$user->only(['id', 'name', 'email', 'is_active']),
                'roles' => $user->getRoleNames(),
            ],
            'roles' => Role::options(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $removesOwnOwner = $user->is($request->user())
            && (! in_array(Role::Owner->value, $data['roles'], true) || ! ($data['is_active'] ?? true));
        if ($removesOwnOwner) {
            return back()->with('error', 'Anda tidak dapat mencabut peran Owner atau menonaktifkan akun Anda sendiri.');
        }

        DB::transaction(function () use ($user, $data): void {
            $user->update(collect($data)->except('roles')->all());
            $user->syncRoles($data['roles']);
        });

        return redirect()->route('master.pengguna.index')->with('success', 'Pengguna diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
            'is_active' => ['boolean'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::enum(Role::class)],
        ], [], ['roles' => 'peran']);
    }
}
