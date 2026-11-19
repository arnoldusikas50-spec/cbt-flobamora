<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AuthRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga bahwa sesi yang sudah ada masih mewakili akun yang masih berhak masuk.
 *
 * `is_active` dan pencabutan sesi sebelumnya hanya ditegakkan saat login, jadi
 * menonaktifkan akun atau me-reset login tidak menghentikan apa pun: cookie sesi
 * yang sudah terbit tetap berlaku sampai pemiliknya keluar sendiri. Middleware ini
 * menutup celah antara keputusan administrator dan request berikutnya.
 */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $user->is_active) {
            return $this->usir($request, $user, 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
        }

        if ($user->sesiDicabut()) {
            return $this->usir($request, $user, 'Sesi Anda dihentikan oleh administrator. Silakan login kembali.');
        }

        return $next($request);
    }

    /**
     * Sesi yang ditandai dicabut (reset login / reset kata sandi oleh pengelola akun)
     * dihentikan, tapi akun yang masih aktif boleh login lagi seperti biasa. Pemilik
     * sesi diarahkan ke portal login yang sesuai dengan perannya, bukan selalu ke
     * portal siswa.
     */
    private function usir(Request $request, User $user, string $pesan): Response
    {
        // Hitung URL portal sebelum logout; sesudah logout peran tidak bisa dibaca lagi.
        $portalUrl = AuthRedirect::urlForRole((string) $user->role);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $pesan,
                'code' => 'ACCOUNT_ACCESS_REVOKED',
                'redirect' => $portalUrl,
            ], 401);
        }

        return redirect()->to($portalUrl)->withErrors(['identifier' => $pesan]);
    }
}
