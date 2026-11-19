<?php

namespace App\Http\Middleware;

use App\Support\AuthRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleStudentSession
{
    /**
     * Pastikan hanya satu sesi browser aktif per siswa (FR-ID-04).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isStudent()) {
            $currentSessionId = $request->session()->getId();

            // Jika session id tersimpan di database berbeda dengan sesi saat ini
            if ($user->current_session_id && $user->current_session_id !== $currentSessionId) {
                $portalUrl = AuthRedirect::urlForRole((string) $user->role);

                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Sesi Anda telah berakhir karena akun ini telah login di perangkat atau jendela peramban lain.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'code' => 'DUPLICATE_SESSION_DETECTED',
                        'redirect' => $portalUrl,
                    ], 401);
                }

                return redirect()->to($portalUrl)->withErrors([
                    'identifier' => $message,
                ]);
            }
        }

        return $next($request);
    }
}
