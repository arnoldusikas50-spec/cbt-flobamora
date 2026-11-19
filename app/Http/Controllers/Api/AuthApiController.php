<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    /**
     * REST API v1 Login (FR-API-01).
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($request->input('identifier'));
        $password = $request->input('password');
        $throttleKey = 'api_login|'.Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user) {
            $student = Student::where('nis', $identifier)
                ->orWhere('participant_number', $identifier)
                ->first();

            if ($student && $student->user_id) {
                $user = User::find($student->user_id);
            }
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'success' => false,
                'message' => 'Kombinasi kredensial tidak valid.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun dinonaktifkan.',
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $plainToken = $user->generateApiToken();
        $user->update([
            'last_login_at' => Carbon::now(),
            'last_login_ip' => $request->ip(),
        ]);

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
