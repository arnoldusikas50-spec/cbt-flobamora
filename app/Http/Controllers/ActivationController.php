<?php

namespace App\Http\Controllers;

use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Aktivasi siswa massal (port CI4 Cbtactivate — FR-G13).
 *
 * Mengaktifkan / menonaktifkan akun siswa secara massal:
 *  - per siswa (ids[]), atau
 *  - per ruang + sesi (semua siswa yang teralokasi di sana).
 *
 * Siswa yang belum punak akun User akan didaftarkan otomatis saat diaktifkan.
 */
class ActivationController extends Controller
{
    /* ------------------------------------------------------------------
     | Daftar siswa per ruang & sesi (port getSiswaRuang)
     ------------------------------------------------------------------ */

    public function siswaRuang(Request $request): JsonResponse|View
    {
        if (! $request->wantsJson() && ! $request->ajax() && (! $request->filled('ruang_id') || ! $request->filled('session_id'))) {
            $rooms = ExamRoom::orderBy('name')->get(['id', 'code', 'name', 'capacity']);
            $sessions = ExamSession::orderBy('start_time')->get(['id', 'code', 'name', 'start_time', 'end_time']);

            return view('cbt.admin.exam.aktivasi_peserta', compact('rooms', 'sessions'));
        }

        $request->validate([
            'ruang_id' => ['required', 'integer', 'exists:exam_rooms,id'],
            'session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
        ]);

        $room = ExamRoom::find($request->input('ruang_id'));
        $session = ExamSession::find($request->input('session_id'));

        $allocations = StudentExamAllocation::with(['student.user'])
            ->where('exam_room_id', $room->id)
            ->where('exam_session_id', $session->id)
            ->orderBy('student_id')
            ->get();

        $siswa = $allocations->map(function (StudentExamAllocation $a) {
            $student = $a->student;
            $user = $student->user;

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'participant_number' => $student->participant_number,
                'name' => $student->name,
                'room_id' => $a->exam_room_id,
                'session_id' => $a->exam_session_id,
                'seat_number' => $a->seat_number,
                'has_account' => $user !== null,
                'is_active' => $user?->is_active ?? false,
                'username' => $user?->username ?? null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
            ],
            'session' => [
                'id' => $session->id,
                'code' => $session->code,
                'name' => $session->name,
            ],
            'siswa' => $siswa,
            'total' => $siswa->count(),
        ]);
    }

    /* ------------------------------------------------------------------
     | Aktivasi / nonaktifkan siswa berdasarkan ID array
     ------------------------------------------------------------------ */

    public function activate(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'active' => ['required', 'boolean'],
        ]);

        $studentIds = array_unique(array_map('intval', $request->input('ids')));
        $active = (bool) $request->input('active');

        $result = $this->applyActivation($studentIds, $active);

        return response()->json([
            'success' => true,
            'jumlah' => $result['jumlah'],
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'msg' => $result['msg'],
        ]);
    }

    /* ------------------------------------------------------------------
     | Aktivasi / nonaktifkan semua siswa dalam ruang + sesi
     ------------------------------------------------------------------ */

    public function activateSession(Request $request): JsonResponse
    {
        $request->validate([
            'ruang_id' => ['required', 'integer', 'exists:exam_rooms,id'],
            'session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'active' => ['required', 'boolean'],
        ]);

        $room = ExamRoom::find($request->input('ruang_id'));
        $session = ExamSession::find($request->input('session_id'));
        $active = (bool) $request->input('active');

        $studentIds = StudentExamAllocation::where('exam_room_id', $room->id)
            ->where('exam_session_id', $session->id)
            ->pluck('student_id')
            ->unique()
            ->values()
            ->all();

        if (empty($studentIds)) {
            return response()->json([
                'success' => true,
                'jumlah' => 0,
                'created' => 0,
                'skipped' => 0,
                'msg' => 'Tidak ada siswa di sesi terpilih.',
            ]);
        }

        $result = $this->applyActivation($studentIds, $active);

        return response()->json([
            'success' => true,
            'jumlah' => $result['jumlah'],
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'msg' => $result['msg'],
        ]);
    }

    /* ------------------------------------------------------------------
     | Inti aktivasi (port applyActivation CI4)
     ------------------------------------------------------------------ */

    protected function applyActivation(array $studentIds, bool $active): array
    {
        $success = 0;
        $created = 0;
        $skipped = 0;

        foreach ($studentIds as $studentId) {
            $student = Student::with('user')->find($studentId);

            if (! $student || (empty($student->nisn) && empty($student->nis) && empty($student->participant_number))) {
                $skipped++;

                continue;
            }

            // Username = NISN / NIS / participant_number (fallback NIS)
            $username = $student->nisn ?? $student->nis ?? $student->participant_number ?? ('siswa_'.$student->id);
            $username = trim((string) $username);

            if ($username === '') {
                $skipped++;

                continue;
            }

            $user = $student->user;

            if ($user) {
                // Akun sudah ada -> ubah is_active saja
                $user->update(['is_active' => $active]);
                $success++;
            } elseif ($active) {
                // Belum punya akun & ingin diaktifkan -> buat baru
                $newUser = User::create([
                    'name' => $student->name,
                    'username' => $username,
                    'email' => $username.'@siswa.local',
                    'password' => Hash::make('123456'),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);

                $student->update(['user_id' => $newUser->id]);
                $created++;
                $success++;
            } else {
                // Tidak aktif & belum punya akun -> tidak ada yang perlu dilakukan
                $skipped++;
            }
        }

        $jumlah = $success;
        $msg = $active
            ? "{$jumlah} siswa diaktifkan"
            : "{$jumlah} siswa dinonaktifkan";

        if ($created > 0) {
            $msg .= " ({$created} akun baru dibuat)";
        }
        if ($skipped > 0) {
            $msg .= ", {$skipped} dilewati";
        }

        return [
            'jumlah' => $jumlah,
            'created' => $created,
            'skipped' => $skipped,
            'msg' => $msg,
        ];
    }
}
