<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\VerifikasiLoginAction;
use App\Enums\LoginAttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    /**
     * REST API v1 Login (FR-API-01).
     *
     * Verifikasi kredensial, throttle, dan audit didelegasikan ke
     * VerifikasiLoginAction (jalur yang sama dengan login web); di sini
     * hanya pemetaan status dan penerbitan token. Throttle memakai
     * prefix `api_login|` agar kuota kegagalannya terpisah dari web,
     * dan token tidak dibatasi portal/peran.
     */
    public function login(Request $request, VerifikasiLoginAction $verifier): JsonResponse
    {
        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $result = $verifier->execute(
            trim($request->input('identifier')),
            $request->input('password'),
            (string) $request->ip(),
            'api_login',
            null,
            $request->userAgent(),
        );

        if ($result->status === LoginAttemptStatus::Throttled) {
            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$result->retryAfterSeconds} detik.",
            ], 429);
        }

        if ($result->status === LoginAttemptStatus::InvalidCredentials) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi kredensial tidak valid.',
            ], 401);
        }

        if ($result->status === LoginAttemptStatus::InactiveAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Akun dinonaktifkan.',
            ], 403);
        }

        $user = $result->user;
        $plainToken = $user->generateApiToken();

        return response()->json([
            'success' => true,
            'message' => 'Autentikasi berhasil.',
            'data' => [
                'token' => $plainToken,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'student' => $user->isStudent() ? $user->student : null,
            ],
        ]);
    }

    /**
     * REST API v1 Logout (FR-API-01).
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token) {
            $hashedToken = hash('sha256', $token);
            User::where('api_token', $hashedToken)->update(['api_token' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar (token dicabut).',
        ]);
    }

    /**
     * REST API v1 User Info (FR-API-01).
     */
    public function me(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan.',
            ], 401);
        }

        $hashedToken = hash('sha256', $token);
        // Akun nonaktif harus mati di semua jalur token, bukan hanya di login:
        // ApiTokenMiddleware sudah menyaring is_active, me() dulunya tidak.
        $user = User::where('api_token', $hashedToken)->where('is_active', true)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau telah kedaluwarsa.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'student' => $user->isStudent() ? $user->student : null,
            ],
        ]);
    }
}
