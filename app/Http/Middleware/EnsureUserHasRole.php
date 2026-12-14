<?php

namespace App\Http\Middleware;

use App\Models\Akun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Reject authenticated users whose role is not allowed for the route.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $normalized = array_map(
            fn (string $role): string => strtolower($role),
            $roles,
        );

        $peran = $user instanceof Akun
            ? strtolower($user->peran)
            : strtolower((string) ($user->peran ?? $user->role ?? ''));

        if (! in_array($peran, $normalized, true)) {
            abort(403);
        }

        return $next($request);
    }
}
