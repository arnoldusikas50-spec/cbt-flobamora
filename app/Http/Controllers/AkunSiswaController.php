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

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $siswa = $user->student ?? Student::query()->where('user_id', $user->id)->firstOrFail();

        $input = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'in:L,P'],
            'child_order' => ['nullable', 'integer', 'min:1', 'max:20'],
            'total_siblings' => ['nullable', 'integer', 'min:0', 'max:20'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'distance_to_school' => ['nullable', 'integer', 'min:0', 'max:500'],
            'travel_time' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        $siswa->update($input);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user !== null, 403, 'Harus login.');

        return $user;
    }
}
