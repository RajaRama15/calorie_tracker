<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Peran akun Anda tidak memiliki izin untuk mengakses sumber daya ini.',
                    'code' => 'FORBIDDEN_ROLE',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, 'Akses ditolak. Halaman ini khusus untuk peran '.implode(', ', $roles).'.');
        }

        return $next($request);
    }
}
