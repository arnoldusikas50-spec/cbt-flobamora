<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserPanitiaController extends Controller
{
    /**
     * Tampilkan daftar Panitia dan Pengawas Ujian.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $roleFilter = $request->query('role'); // 'panitia', 'pengawas', or null

        $query = User::whereIn('role', ['panitia', 'pengawas'])->latest();

        if ($roleFilter) {
            $query->where('role', $roleFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        $totalPanitia = User::where('role', 'panitia')->count();
        $totalPengawas = User::where('role', 'pengawas')->count();
        $totalActive = User::whereIn('role', ['panitia', 'pengawas'])->where('is_active', true)->count();

        return view('cbt.admin.users.panitia', compact(
            'users',
            'totalPanitia',
            'totalPengawas',
            'totalActive',
            'search',
            'roleFilter'
        ));
    }

    /**
     * Simpan Panitia atau Pengawas baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:panitia,pengawas'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'role.in' => 'Peran harus berupa Panitia atau Pengawas.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? strtolower(trim($validated['username'])).'@cbt.local',
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        $roleLabel = $validated['role'] === 'panitia' ? 'Panitia' : 'Pengawas';

        return redirect()->route('cbt.admin.users.panitia.index')
            ->with('success', "Akun {$roleLabel} {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Perbarui data Panitia atau Pengawas.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role, ['panitia', 'pengawas'], true)) {
            return back()->with('error', 'Pengguna yang dipilih bukan Panitia atau Pengawas.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:panitia,pengawas'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'role.in' => 'Peran harus berupa Panitia atau Pengawas.',
        ]);

        $user->name = $validated['name'];
        $user->username = strtolower(trim($validated['username']));
        $user->email = $validated['email'] ?? null;
        $user->role = $validated['role'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            // Sandi ditulis oleh pengelola akun: akses lama tidak boleh bertahan.
            $user->cabutSesiDanToken();
        }

        $user->save();

        return redirect()->route('cbt.admin.users.panitia.index')
            ->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    /**
     * Toggle status aktif akun.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$statusStr}.");
    }

    /**
     * Reset login aktif / paksa logout.
     */
    public function resetLogin(User $user): RedirectResponse
    {
        $user->cabutSesiDanToken();

        return back()->with('success', "Sesi login {$user->name} berhasil direset.");
    }

    /**
     * Ubah kata sandi.
     */
    public function changePassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);
        $user->cabutSesiDanToken();

        return back()->with('success', "Kata sandi {$user->name} berhasil diperbarui.");
    }

    /**
     * Hapus Panitia / Pengawas.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('cbt.admin.users.panitia.index')
            ->with('success', "Akun {$name} berhasil dihapus.");
    }
}
