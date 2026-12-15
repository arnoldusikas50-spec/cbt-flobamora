<?php

namespace App\Actions\Auth;

use App\Enums\LoginAttemptStatus;
use App\Models\ExamActivityLog;
use App\Models\Student;
use App\Models\User;
use App\Support\StaffRole;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Satu jalur verifikasi kredensial untuk login web dan login API.
 *
 * Sebelumnya AuthController dan AuthApiController masing-masing menulis
 * resolusi identifier, throttle, dan cek password sendiri-sendiri hingga
 * divergen (API tanpa audit, misalnya). Sekarang keduanya memanggil action
 * ini dan hanya menerjemahkan LoginAttemptStatus menjadi responsnya.
 *
 * Urutan yang dipertahankan dari perilaku lama: throttle dicek sebelum
 * pencarian akun; kegagalan kredensial yang ditemukan dicatat audit dan
 * di-hit throttle-nya; akun nonaktif / portal salah tidak dihitung sebagai
 * kegagalan dan throttle baru dibersihkan setelah semua lolos.
 *
 * Portal hanya divalidasi bila pemanggil mengisinya (web). Jalur API
 * token memang tidak dibatasi portal — token Exam Browser diterbitkan
 * untuk peran apa pun yang kredensialnya sah (lihat AuthApiController).
 */
class VerifikasiLoginAction
{
    public const MAX_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 60;

    /**
     * Hash bcrypt valid milik sandi acak yang tidak pernah diterbitkan.
     * Dipakai sebagai pasangan Hash::check saat akun tidak ditemukan
     * (atau tidak punya hash sandi), supaya waktu respons kegagalan
     * tidak membocorkan ada-tidaknya akun lewat perbedaan durasi.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$/ZiXT6NFT/dGVgYIIwkHH.0VcDIhNai/TvPqWcD4OVqme6V4dohgi';

    /**
     * Username/email langsung; bila tidak ada, NIS/nomor peserta siswa.
     */
    public function resolveUser(string $identifier): ?User
    {
        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($user) {
            return $user;
        }

        $student = Student::where('nis', $identifier)
            ->orWhere('participant_number', $identifier)
            ->first();

        return ($student && $student->user_id) ? User::find($student->user_id) : null;
    }

    public function execute(
        string $identifier,
        string $password,
        string $ip,
        string $throttlePrefix = '',
        ?string $portal = null,
        ?string $userAgent = null,
    ): LoginAttemptResult {
        $throttleKey = ($throttlePrefix !== '' ? $throttlePrefix.'|' : '')
            .Str::lower($identifier).'|'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return new LoginAttemptResult(
                LoginAttemptStatus::Throttled,
                null,
                RateLimiter::availableIn($throttleKey),
            );
        }

        $user = $this->resolveUser($identifier);

        if (! $this->credentialsValid($user, $password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            if ($user) {
                $this->catatAudit($user, 'LOGIN_FAILED', $ip, [
                    'user_agent' => $userAgent,
                    'identifier' => $identifier,
                    'reason' => 'Invalid password',
                ]);
            }

            return new LoginAttemptResult(LoginAttemptStatus::InvalidCredentials, $user);
        }

        if (! $user->is_active) {
            return new LoginAttemptResult(LoginAttemptStatus::InactiveAccount, $user);
        }

        if ($portal === 'student' && ! $user->isStudent()) {
            return new LoginAttemptResult(LoginAttemptStatus::WrongPortal, $user);
        }

        if ($portal === 'staff' && ! StaffRole::isStaff($user)) {
            return new LoginAttemptResult(LoginAttemptStatus::WrongPortal, $user);
        }

        RateLimiter::clear($throttleKey);

        $user->update([
            'last_login_at' => Carbon::now(),
            'last_login_ip' => $ip,
        ]);

        $this->catatAudit($user, 'LOGIN_SUCCESS', $ip, [
            'user_id' => $user->id,
            'role' => $user->role,
            'user_agent' => $userAgent,
        ]);

        return new LoginAttemptResult(LoginAttemptStatus::Success, $user);
    }

    /**
     * Validasi lewat UserProvider guard — jalur internal yang sama dengan
     * SessionGuard::attempt() (provider->validateCredentials) — ditambah
     * rehash bila algoritma hash sandi perlu naik. Hash::check manual
     * sebelumnya tidak memanfaatkan keduanya.
     *
     * Bila akun tidak ditemukan, satu bcrypt tetap diverifikasi terhadap
     * hash dummy agar cabang "akun tidak ada" tidak selesai jauh lebih
     * cepat daripada cabang "sandi salah" (timing oracle).
     */
    private function credentialsValid(?User $user, string $password): bool
    {
        $hashed = $user?->getAuthPassword();

        if ($user === null || ! is_string($hashed) || $hashed === '') {
            Hash::check($password, self::DUMMY_PASSWORD_HASH);

            return false;
        }

        $provider = Auth::guard('web')->getProvider();

        if (! $provider->validateCredentials($user, ['password' => $password])) {
            return false;
        }

        $provider->rehashPasswordIfRequired($user, ['password' => $password]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function catatAudit(User $user, string $eventType, string $ip, array $payload): void
    {
        ExamActivityLog::create([
            'exam_attempt_id' => null,
            'student_id' => $user->isStudent() ? $user->student?->id : null,
            'event_type' => $eventType,
            'ip_address' => $ip,
            'payload' => $payload,
        ]);
    }
}
