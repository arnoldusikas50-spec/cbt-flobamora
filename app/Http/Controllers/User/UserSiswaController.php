<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserSiswaController extends Controller
{
    /**
     * Tampilkan data akun Siswa dengan filter kelas & pencarian.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $classroomId = $request->query('classroom_id');
        $sessionFilter = $request->query('session_filter'); // 'has_session', 'no_session'

        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();

        $query = Student::with(['user', 'classroom'])->orderBy('name');

        if ($classroomId) {
            $query->where('classroom_id', $classroomId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('participant_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('username', 'like', "%{$search}%");
                    });
            });
        }

        if ($sessionFilter === 'has_session') {
            // Penanda 'sesi-dicabut' membuat kolom terisi padahal tidak ada sesi hidup.
            $query->whereHas('user', function ($q) {
                $q->whereNotNull('current_session_id')
                    ->where('current_session_id', '!=', User::SESI_DICABUT);
            });
        } elseif ($sessionFilter === 'no_session') {
            $query->whereHas('user', function ($q) {
                $q->whereNull('current_session_id')
                    ->orWhere('current_session_id', User::SESI_DICABUT);
            });
        }

        $students = $query->paginate(20)->withQueryString();

        $totalStudents = Student::count();
        $totalActiveAccounts = User::where('role', 'siswa')->where('is_active', true)->count();
        $totalActiveSessions = User::where('role', 'siswa')
            ->whereNotNull('current_session_id')
            ->where('current_session_id', '!=', User::SESI_DICABUT)
            ->count();

        return view('cbt.admin.users.siswa', compact(
            'students',
            'classrooms',
            'totalStudents',
            'totalActiveAccounts',
            'totalActiveSessions',
            'search',
            'classroomId',
            'sessionFilter'
        ));
    }

    /**
     * Buat atau aktifkan akun Siswa.
     */
    public function activateStudent(Request $request, Student $student): RedirectResponse
    {
        if ($student->user_id && $student->user) {
            $user = $student->user;
            $user->update(['is_active' => ! $user->is_active]);
            $statusStr = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

            return back()->with('success', "Akun siswa {$student->name} berhasil {$statusStr}.");
        }

        // Generate user baru dari NISN / NIS / No Peserta
        $username = $student->nisn ?: $student->nis ?: ($student->participant_number ?: Str::slug($student->name, ''));
        $username = strtolower(trim($username));

        $count = 1;
        $base = $username;
        while (User::where('username', $username)->exists()) {
            $username = $base.$count;
            $count++;
        }

        $password = $student->nisn ?: $student->nis ?: '123456';

        $user = User::create([
            'name' => $student->name,
            'username' => $username,
            'email' => "{$username}@siswa.cbt",
            'password' => Hash::make($password),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $student->update(['user_id' => $user->id]);

        return back()->with('success', "Akun siswa {$student->name} berhasil dibuat (Username: {$username}, Password: {$password}).");
    }

    /**
     * Toggle status aktif akun Siswa.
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
     * Reset login aktif / paksa logout Siswa (FR-OP-02).
     */
    public function resetLogin(User $user): RedirectResponse
    {
        $user->cabutSesiDanToken();

        return back()->with('success', "Sesi login siswa {$user->name} berhasil direset.");
    }

    /**
     * Reset kata sandi Siswa.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $student = $user->student;
        $defaultPassword = $student?->nisn ?: $student?->nis ?: '123456';
        $newPassword = $request->input('password', $defaultPassword);

        $user->update([
            'password' => Hash::make($newPassword),
        ]);
        $user->cabutSesiDanToken();

        return back()->with('success', "Kata sandi siswa {$user->name} berhasil direset menjadi: {$newPassword}");
    }

    /**
     * Aksi Massal: Aktifkan atau Nonaktifkan akun Siswa (semua atau per kelas).
     */
    public function batchActivate(Request $request): RedirectResponse
    {
        $action = $request->input('action', 'activate_all');
        $classroomId = $request->input('classroom_id');

        $studentQuery = Student::query();
        if ($classroomId) {
            $studentQuery->where('classroom_id', $classroomId);
        }

        if ($action === 'activate_all') {
            // 1. Buatkan akun bagi siswa yang belum punya
            $studentsWithoutAccount = (clone $studentQuery)->whereNull('user_id')->get();
            foreach ($studentsWithoutAccount as $st) {
                $username = strtolower(trim($st->nisn ?: $st->nis ?: ($st->participant_number ?: Str::slug($st->name, ''))));
                $count = 1;
                $base = $username;
                while (User::where('username', $username)->exists()) {
                    $username = $base.$count;
                    $count++;
                }

                $password = $st->nisn ?: $st->nis ?: '123456';
                $user = User::create([
                    'name' => $st->name,
                    'username' => $username,
                    'email' => "{$username}@siswa.cbt",
                    'password' => Hash::make($password),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);

                $st->update(['user_id' => $user->id]);
            }

            // 2. Aktifkan user id yang terkait
            $userIds = (clone $studentQuery)->whereNotNull('user_id')->pluck('user_id');
            User::whereIn('id', $userIds)->update(['is_active' => true]);

            return back()->with('success', 'Akun siswa berhasil diaktifkan secara massal.');
        } elseif ($action === 'deactivate_all') {
            $userIds = (clone $studentQuery)->whereNotNull('user_id')->pluck('user_id');
            User::whereIn('id', $userIds)->update(['is_active' => false]);

            return back()->with('success', 'Akun siswa berhasil dinonaktifkan secara massal.');
        }

        return back();
    }

    /**
     * Aksi Massal: Reset semua sesi login siswa yang sedang menggantung.
     */
    public function batchResetLogin(Request $request): RedirectResponse
    {
        $classroomId = $request->input('classroom_id');

        $studentQuery = Student::query();
        if ($classroomId) {
            $studentQuery->where('classroom_id', $classroomId);
        }

        $userIds = $studentQuery->whereNotNull('user_id')->pluck('user_id');
        User::whereIn('id', $userIds)->update(User::atributAksesDicabut());

        return back()->with('success', 'Seluruh sesi login siswa berhasil direset.');
    }
}
