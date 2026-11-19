<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware autentikasi statis untuk REST API v1 CBT (Exam Browser).
 *
 * Membaca Authorization: Bearer <token>, cocokkan dengan User.api_token
 * (hash sha256 — sama dengan /api/v1/auth via AuthApiController), lalu
 * pasang user terhubung ke request attribute `api_user` untuk dibaca
 * controller API. Tidak menggunakan sesi web.
 */
class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi diperlukan.',
            ], 401);
        }

        $user = User::where('api_token', hash('sha256', $token))
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau telah kedaluwarsa.',
            ], 401);
        }

        $request->attributes->set('api_user', $user);

        return $next($request);
    }
}
