<?php

namespace App\Http\Controllers;

use App\Models\ExamActivityLog;
use App\Models\Student;
use App\Models\User;
use App\Support\AuthRedirect;
use App\Support\StaffRole;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login peserta siswa.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole(['admin', 'guru', 'panitia', 'pengawas'])) {
                return redirect()->route('cbt.admin.dashboard');
            }

            // Siswa diarahkan ke ujian aktif terakhir atau halaman awal
            return redirect()->to('/cbt/siswa');
        }

        return view('auth.login');
    }

    /**
     * Alias untuk login peserta siswa.
     */
    public function showStudentLogin(): View|RedirectResponse
    {
        return $this->showLogin();
    }

    /**
     * Tampilkan halaman login admin/guru/panitia/pengawas (staf CBT).
     */
    public function showAdminLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole(['admin', 'guru', 'panitia', 'pengawas'])) {
                return redirect()->route('cbt.admin.dashboard');
            }

            return redirect()->to('/cbt/siswa');
        }

        return view('auth.admin_login');
    }

    /**
     * Proses autentikasi login portal siswa (POST /login).
     */
    public function login(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, 'student');
    }

    /**
     * Proses autentikasi login portal staf (POST /auth).
     */
    public function loginStaff(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, 'staff');
    }

    /**
     * Proses autentikasi login (FR-ID-01, FR-ID-03, FR-ID-04).
     *
     * Portal ditentukan oleh URL tujuan: /login hanya menerima akun siswa,
     * /auth hanya menerima admin/guru/panitia/pengawas.
     */
    private function attemptLogin(Request $request, string $portal): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Username, NIS, atau Nomor Peserta wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = trim($request->input('identifier'));
        $password = $request->input('password');
        $throttleKey = Str::lower($identifier).'|'.$request->ip();

        // 1. Rate Limiting (FR-ID-03: Maks 5 percobaan gagal per menit)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // 2. Pencarian Akun Pengguna
        $user = null;

        // Cari langsung via username atau email
        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        // Jika belum ditemukan, coba cari via data Siswa (NIS atau Nomor Peserta)
        if (! $user) {
            $student = Student::where('nis', $identifier)
                ->orWhere('participant_number', $identifier)
                ->first();

            if ($student && $student->user_id) {
                $user = User::find($student->user_id);
            }
        }

        // 3. Verifikasi Keberadaan Akun dan Password
        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            // Jejak audit login gagal
            if ($user) {
                ExamActivityLog::create([
                    'exam_attempt_id' => null,
                    'student_id' => $user->isStudent() ? $user->student?->id : null,
                    'event_type' => 'LOGIN_FAILED',
                    'ip_address' => $request->ip(),
                    'payload' => [
                        'user_agent' => $request->userAgent(),
                        'identifier' => $identifier,
                        'reason' => 'Invalid password',
                    ],
                ]);
            }

            throw ValidationException::withMessages([
                'identifier' => 'Kombinasi identitas pengguna atau kata sandi tidak valid.',
            ]);
        }

        // 4. Verifikasi Status Aktif Akun
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ]);
        }

        // 5. Verifikasi portal login sesuai peran (portal ditentukan URL)
        if ($portal === 'student' && ! $user->isStudent()) {
            throw ValidationException::withMessages([
                'identifier' => 'admin/guru/panitia/pengawas tidak di diizinkan login disini!.',
            ]);
        }

        if ($portal === 'staff' && ! StaffRole::isStaff($user)) {
            throw ValidationException::withMessages([
                'identifier' => 'Siswa tidak di diizinkan login disini!.',
            ]);
        }

        // 6. Sukses Login: Clear Throttle & Regenerate Session
        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // 7. Simpan sesi aktif saat ini untuk deteksi sesi tunggal (FR-ID-04)
        $user->update([
            'current_session_id' => $request->session()->getId(),
            'last_login_at' => Carbon::now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Audit Log Login Sukses
        ExamActivityLog::create([
            'exam_attempt_id' => null,
            'student_id' => $user->isStudent() ? $user->student?->id : null,
            'event_type' => 'LOGIN_SUCCESS',
            'ip_address' => $request->ip(),
            'payload' => [
                'user_id' => $user->id,
                'role' => $user->role,
                'user_agent' => $request->userAgent(),
            ],
        ]);

        // 8. Redirect Sesuai Peran. Cookie portal diingat browser selama 1 tahun
        // supaya tamu yang sesinya habis langsung diarahkan ke portal login yang
        // sesuai (siswa vs staf), walaupun bagian yang dituju netral.
        $portalCookie = cookie(
            AuthRedirect::PORTAL_COOKIE,
            AuthRedirect::portalForRole((string) $user->role),
            60 * 24 * 365
        );

        if ($user->hasRole(['admin', 'guru', 'panitia', 'pengawas'])) {
            return redirect()->intended(route('cbt.admin.dashboard'))->withCookie($portalCookie);
        }

        return redirect()->intended('/cbt/siswa')->withCookie($portalCookie);
    }

    /**
     * Proses logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            $user->update([
                'current_session_id' => null,
            ]);

            ExamActivityLog::create([
                'exam_attempt_id' => null,
                'student_id' => $user->isStudent() ? $user->student?->id : null,
                'event_type' => 'LOGOUT',
                'ip_address' => $request->ip(),
                'payload' => [
                    'user_id' => $user->id,
                ],
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect sesuai peran terakhir (FR-ID-02)
        if ($user && $user->hasRole(['admin', 'guru', 'panitia', 'pengawas'])) {
            return redirect()->route('login.admin')->with('success', 'Anda telah berhasil keluar.');
        }

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
