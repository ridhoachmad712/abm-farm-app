<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Menolak akun nonaktif atau tanpa peran, lalu mengeluarkannya. */
class EnsureUserCanUseApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->canUseApp()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda nonaktif atau belum memiliki peran. Hubungi Owner.');
        }

        return $next($request);
    }
}
