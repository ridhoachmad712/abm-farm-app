<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Support\Abilities;
use App\Support\EggCount;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames()->map(fn (string $r) => Role::tryFrom($r)?->label() ?? $r)->values(),
                ] : null,
            ],
            'can' => fn () => Abilities::forUser($user),
            'farm' => ['eggs_per_tray' => EggCount::perTray()],
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
