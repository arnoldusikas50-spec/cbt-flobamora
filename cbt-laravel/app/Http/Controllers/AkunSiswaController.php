<?php

namespace App\Http\Controllers;

use App\Actions\User\GantiKredensialAction;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Ganti username & password sendiri untuk peserta (port CI4 Siswa::gantiPassword dan
 * Frontend\Profile::changePassword).
 *
 * CI4 memverifikasi password lama tetapi tidak membatasi panjang sandi baru maupun
 * memeriksa apakah username sudah dipakai, dan pesan galahnya ditulis langsung ke HTML.
 * Aturan validasi di sini sama dengan portal guru supaya satu kebijakan berlaku untuk
 * semua peran.
 */
class AkunSiswaController extends Controller
{
    public function __construct(private readonly GantiKredensialAction $kredensial) {}

    public function index(Request $request): View
    {
        $user = $this->user($request);

        return view('cbt.siswa.akun', [
            'user' => $user,
            'siswa' => $user->student ?? Student::query()->where('user_id', $user->id)->first(),
            'passwordMinimal' => (int) config('cbt.security.password_min_length'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $input = $request->validate([
            'username' => ['nullable', 'string', 'min:3', 'max:50'],
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'string', 'min:'.(int) config('cbt.security.password_min_length'), 'max:100'],
        ]);

        try {
            $this->kredensial->execute($user, $input, $request->ip());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user !== null, 403, 'Harus login.');

        return $user;
    }
}
