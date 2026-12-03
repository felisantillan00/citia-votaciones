<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRol
{
    public function handle(Request $request, Closure $next, string $rol): Response
    {
        $user = $request->user();

        if (! $user || ! $user->activo) {
            Auth::logout();

            return redirect()->route('login');
        }

        abort_unless($user->rol === $rol, 403, 'No tenés permiso para acceder a esta sección.');

        return $next($request);
    }
}
