<?php

namespace App\Http\Middleware;

use App\Support\AuthRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CbtRoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'redirect' => AuthRedirect::guestUrl($request),
                ], 401);
            }

            return redirect()->guest(AuthRedirect::guestUrl($request));
        }

        if (! $user->is_active) {
            // Portal dihitung sebelum sesi di-logout.
            $portalUrl = AuthRedirect::urlForRole((string) $user->role);

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to($portalUrl)->withErrors([
                'identifier' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin / panitia CBT.',
            ]);
        }

        if (! empty($roles) && ! $user->hasRole($roles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden: Peran Anda ('.$user->role.') tidak diizinkan mengakses modul ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
