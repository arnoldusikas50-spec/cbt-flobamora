<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserGuruController extends Controller
{
    /**
     * Tampilkan data akun Guru.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status'); // 'active', 'inactive', 'no_account'

        $query = Teacher::with('user')->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($status === 'active') {
            $query->whereHas('user', fn ($q) => $q->where('is_active', true));
        } elseif ($status === 'inactive') {
            $query->whereHas('user', fn ($q) => $q->where('is_active', false));
        } elseif ($status === 'no_account') {
            $query->whereNull('user_id');
        }

        $teachers = $query->paginate(15)->withQueryString();

        $totalTeachers = Teacher::count();
        $totalActive = User::where('role', 'guru')->where('is_active', true)->count();
        $totalNoAccount = Teacher::whereNull('user_id')->count();

        return view('cbt.admin.users.guru', compact('teachers', 'totalTeachers', 'totalActive', 'totalNoAccount', 'search', 'status'));
    }

    /**
     * Buat atau sinkronkan akun login untuk Guru.
     */
    public function activateTeacher(Request $request, Teacher $teacher): RedirectResponse
    {
        if ($teacher->user_id && $teacher->user) {
            // Sudah punya akun, toggle statusnya
            $user = $teacher->user;
            $user->update(['is_active' => ! $user->is_active]);
            $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

            return back()->with('success', "Akun guru {$teacher->name} berhasil {$statusStr}.");
        }

        // Generate username unik dari NIP atau nama
        $baseUsername = $teacher->nip ? preg_replace('/[^0-9a-zA-Z]/', '', $teacher->nip) : Str::slug($teacher->name, '');
        $username = strtolower($baseUsername);

        // Jika username sudah ada, tambahkan angka pembeda
        $count = 1;
        while (User::where('username', $username)->exists()) {
            $username = strtolower($baseUsername).$count;
            $count++;
        }

        $password = $request->input('password', '123456');

        $user = User::create([
            'name' => $teacher->name,
            'username' => $username,
            'email' => $teacher->email ?: "{$username}@guru.cbt",
            'password' => Hash::make($password),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $teacher->update(['user_id' => $user->id]);

        return back()->with('success', "Akun guru {$teacher->name} berhasil dibuat (Username: {$username}, Password: {$password}).");
    }

    /**
     * Toggle status aktif akun Guru.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status akun {$user->name} berhasil {$statusStr}.");
    }

    /**
     * Reset login aktif / paksa logout Guru.
     */
    public function resetLogin(User $user): RedirectResponse
    {
        $user->cabutSesiDanToken();

        return back()->with('success', "Sesi login guru {$user->name} berhasil direset.");
    }

    /**
     * Reset kata sandi Guru.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $password = $request->input('password', '123456');

        $user->update([
            'password' => Hash::make($password),
        ]);
        $user->cabutSesiDanToken();

        return back()->with('success', "Kata sandi guru {$user->name} berhasil direset menjadi: {$password}");
    }

    /**
     * Aksi Massal: Aktifkan atau Nonaktifkan semua Guru.
     */
    public function batchActivate(Request $request): RedirectResponse
    {
        $action = $request->input('action', 'activate_all');

        if ($action === 'activate_all') {
            // 1. Buatkan akun bagi guru yang belum punya
            $teachersWithoutAccount = Teacher::whereNull('user_id')->get();
            foreach ($teachersWithoutAccount as $teacher) {
                $baseUsername = $teacher->nip ? preg_replace('/[^0-9a-zA-Z]/', '', $teacher->nip) : Str::slug($teacher->name, '');
                $username = strtolower($baseUsername);
                $count = 1;
                while (User::where('username', $username)->exists()) {
                    $username = strtolower($baseUsername).$count;
                    $count++;
                }

                $user = User::create([
                    'name' => $teacher->name,
                    'username' => $username,
                    'email' => $teacher->email ?: "{$username}@guru.cbt",
                    'password' => Hash::make('123456'),
                    'role' => 'guru',
                    'is_active' => true,
                ]);

                $teacher->update(['user_id' => $user->id]);
            }

            // 2. Aktifkan semua akun guru yang ada
            User::where('role', 'guru')->update(['is_active' => true]);

            return back()->with('success', 'Seluruh akun guru berhasil diaktifkan.');
        } elseif ($action === 'deactivate_all') {
            User::where('role', 'guru')->update(['is_active' => false]);

            return back()->with('success', 'Seluruh akun guru berhasil dinonaktifkan.');
        }

        return back();
    }
}
