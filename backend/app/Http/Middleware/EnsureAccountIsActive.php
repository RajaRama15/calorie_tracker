<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($user && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun Anda berstatus non-aktif. Silakan hubungi administrator atau aktifkan kembali akun Anda.',
                    'code' => 'ACCOUNT_INACTIVE',
                ], Response::HTTP_FORBIDDEN);
            }

            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda berstatus non-aktif.',
            ]);
        }

        return $next($request);
    }
}
