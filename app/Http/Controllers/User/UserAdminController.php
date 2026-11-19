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

class UserAdminController extends Controller
{
    /**
     * Tampilkan daftar akun Administrator.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');

        $query = User::where('role', 'admin')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $admins = $query->paginate(15)->withQueryString();
        $totalActive = User::where('role', 'admin')->where('is_active', true)->count();
        $totalInactive = User::where('role', 'admin')->where('is_active', false)->count();

        return view('cbt.admin.users.admin', compact('admins', 'totalActive', 'totalInactive', 'search'));
    }

    /**
     * Simpan Administrator baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? strtolower(trim($validated['username'])).'@admin.cbt',
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'is_active' => true,
        ]);

        return redirect()->route('cbt.admin.users.admin.index')
            ->with('success', "Administrator {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Perbarui data Administrator.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $user->isAdmin()) {
            return back()->with('error', 'Pengguna yang dipilih bukan administrator.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
        ]);

        $user->name = $validated['name'];
        $user->username = strtolower(trim($validated['username']));
        $user->email = $validated['email'] ?? null;

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            // Ganti sandi dari layar akun juga harus memutus akses yang sudah terbit:
            // tanpa ini, token Exam Browser dan cookie sesi lama tetap hidup sampai
            // pemiliknya keluar sendiri.
            $user->cabutSesiDanToken();
        }

        $user->save();

        return redirect()->route('cbt.admin.users.admin.index')
            ->with('success', "Data Administrator {$user->name} berhasil diperbarui.");
    }

    /**
     * Toggle status aktif/nonaktif Administrator.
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

        return redirect()->route('cbt.admin.users.admin.index')
            ->with('success', "Akun {$user->name} berhasil {$statusStr}.");
    }

    /**
     * Ubah / Reset password Administrator.
     */
    public function changePassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);
        $user->cabutSesiDanToken();

        return redirect()->route('cbt.admin.users.admin.index')
            ->with('success', "Kata sandi untuk {$user->name} berhasil diubah.");
    }

    /**
     * Hapus Administrator.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Sistem harus memiliki minimal satu akun Administrator aktif.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('cbt.admin.users.admin.index')
            ->with('success', "Administrator {$name} berhasil dihapus.");
    }
}
