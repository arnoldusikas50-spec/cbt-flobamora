<?php

namespace App\Http\Controllers;

use App\Actions\Auth\VerifikasiLoginAction;
use App\Enums\LoginAttemptStatus;
use App\Models\ExamActivityLog;
use App\Support\AuthRedirect;
use App\Support\StaffRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login peserta siswa.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (StaffRole::isStaff(Auth::user())) {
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
            if (StaffRole::isStaff(Auth::user())) {
                return redirect()->route('cbt.admin.dashboard');
            }

            return redirect()->to('/cbt/siswa');
        }

        return view('auth.admin_login');
    }

    /**
     * Proses autentikasi login portal siswa (POST /login).
     */
    public function login(Request $request, VerifikasiLoginAction $verifier): RedirectResponse
    {
        return $this->attemptLogin($request, 'student', $verifier);
    }

    /**
     * Proses autentikasi login portal staf (POST /auth).
     */
    public function loginStaff(Request $request, VerifikasiLoginAction $verifier): RedirectResponse
    {
        return $this->attemptLogin($request, 'staff', $verifier);
    }

    /**
     * Proses autentikasi login (FR-ID-01, FR-ID-03, FR-ID-04).
     *
     * Portal ditentukan oleh URL tujuan: /login hanya menerima akun siswa,
     * /auth hanya menerima admin/guru/panitia/pengawas. Verifikasi
     * kredensial, throttle, dan audit didelegasikan ke
     * VerifikasiLoginAction (dipakai juga jalur API); di sini hanya
     * pemetaan status ke pesan validasi dan pengelolaan sesi web.
     */
    private function attemptLogin(Request $request, string $portal, VerifikasiLoginAction $verifier): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Username, NIS, atau Nomor Peserta wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $result = $verifier->execute(
            trim($request->input('identifier')),
            $request->input('password'),
            (string) $request->ip(),
            '',
            $portal,
            $request->userAgent(),
        );

        match ($result->status) {
            LoginAttemptStatus::Throttled => throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$result->retryAfterSeconds} detik.",
            ]),
            LoginAttemptStatus::InvalidCredentials => throw ValidationException::withMessages([
                'identifier' => 'Kombinasi identitas pengguna atau kata sandi tidak valid.',
            ]),
            LoginAttemptStatus::InactiveAccount => throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ]),
            LoginAttemptStatus::WrongPortal => throw ValidationException::withMessages([
                'identifier' => $portal === 'student'
                    ? 'admin/guru/panitia/pengawas tidak di diizinkan login disini!.'
                    : 'Siswa tidak di diizinkan login disini!.',
            ]),
            LoginAttemptStatus::Success => null,
        };

        $user = $result->user;

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Simpan sesi aktif saat ini untuk deteksi sesi tunggal (FR-ID-04).
        // last_login_at/ip sudah diperbarui VerifikasiLoginAction.
        $user->update([
            'current_session_id' => $request->session()->getId(),
        ]);

        // Cookie portal diingat browser selama 1 tahun supaya tamu yang
        // sesinya habis langsung diarahkan ke portal login yang sesuai
        // (siswa vs staf), walaupun bagian yang dituju netral.
        $portalCookie = cookie(
            AuthRedirect::PORTAL_COOKIE,
            AuthRedirect::portalForRole((string) $user->role),
            60 * 24 * 365
        );

        if (StaffRole::isStaff($user)) {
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
        if ($user && StaffRole::isStaff($user)) {
            return redirect()->route('login.admin')->with('success', 'Anda telah berhasil keluar.');
        }

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
