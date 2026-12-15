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
     *
     * Alias rute ini dipertahankan eksplisit di grup ujian, tetapi
     * pemeriksaan yang sama kini juga berjalan global lewat
     * EnsureActiveAccount (grup web) — sesi lama siswa terdeteksi di
     * semua rute, bukan hanya yang memasang alias ini. Keputusan
     * "sesi tergantikan" dibaca dari User::sesiTergantikan() di satu
     * tempat agar kedua jalur tidak divergen.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->hasSession() && $user->sesiTergantikan((string) $request->session()->getId())) {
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

        return $next($request);
    }
}
