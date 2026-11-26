<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentAllocationController extends Controller
{
    /**
     * Tampilkan halaman pembagian ruang & sesi siswa.
     */
    public function index(Request $request): View|JsonResponse
    {
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $rooms = ExamRoom::all();
        $sessions = ExamSession::all();

        $selectedClassId = $request->input('classroom_id', $classrooms->first()?->id);

        $students = $selectedClassId
            ? Student::where('classroom_id', $selectedClassId)
                ->with(['studentExamAllocations.examRoom', 'studentExamAllocations.examSession'])
                ->orderBy('name')
                ->get()
            : collect();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'classrooms' => $classrooms,
                    'rooms' => $rooms,
                    'sessions' => $sessions,
                    'students' => $students,
                ],
            ]);
        }

        return view('cbt.admin.exam.sesi_siswa', compact(
            'classrooms',
            'rooms',
            'sessions',
            'students',
            'selectedClassId'
        ));
    }

    /**
     * Simpan / Perbarui alokasi ruang & sesi siswa tunggal atau massal.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'exam_room_id' => 'required|exists:exam_rooms,id',
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'seat_number' => 'nullable|string|max:20',
            'seat_start' => 'nullable|integer|min:1|max:999',
        ]);

        $count = 0;
        $seatStart = (int) ($validated['seat_start'] ?? 1);

        DB::transaction(function () use ($validated, $seatStart, &$count) {
            foreach ($validated['student_ids'] as $idx => $studentId) {
                $seat = ! empty($validated['seat_number'])
                    ? $validated['seat_number']
                    : str_pad((string) ($seatStart + $idx), 2, '0', STR_PAD_LEFT);

                // Ganti alokasi lama agar 1 siswa tetap memiliki 1 ruang & sesi aktif
                StudentExamAllocation::where('student_id', $studentId)->delete();

                StudentExamAllocation::create([
                    'student_id' => $studentId,
                    'exam_room_id' => $validated['exam_room_id'],
                    'exam_session_id' => $validated['exam_session_id'],
                    'seat_number' => $seat,
                ]);
                $count++;
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Berhasil mengalokasikan {$count} siswa ke ruang & sesi terpilih.",
            ]);
        }

        return redirect()->back()->with('success', "Berhasil mengalokasikan {$count} siswa.");
    }

    /**
     * Simpan atau kosongkan alokasi 1 siswa secara inline dari tabel view.
     */
    public function inlineSave(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'exam_room_id' => 'nullable|exists:exam_rooms,id',
            'exam_session_id' => 'nullable|exists:exam_sessions,id',
            'seat_number' => 'nullable|string|max:20',
        ]);

        $studentId = (int) $validated['student_id'];
        $roomId = $validated['exam_room_id'] ?? null;
        $sessionId = $validated['exam_session_id'] ?? null;

        if (! $roomId && ! $sessionId) {
            StudentExamAllocation::where('student_id', $studentId)->delete();

            return response()->json([
                'success' => true,
                'allocation' => null,
                'message' => 'Alokasi ruang & sesi siswa dikosongkan.',
            ]);
        }

        if (! $roomId || ! $sessionId) {
            return response()->json([
                'success' => false,
                'message' => 'Ruang ujian dan sesi ujian harus dipilih keduanya.',
            ], 422);
        }

        $allocation = DB::transaction(function () use ($studentId, $roomId, $sessionId, $validated) {
            StudentExamAllocation::where('student_id', $studentId)->delete();

            return StudentExamAllocation::create([
                'student_id' => $studentId,
                'exam_room_id' => $roomId,
                'exam_session_id' => $sessionId,
                'seat_number' => $validated['seat_number'] !== '' ? ($validated['seat_number'] ?? null) : null,
            ]);
        });

        return response()->json([
            'success' => true,
            'allocation' => $allocation->load(['examRoom', 'examSession']),
            'message' => 'Alokasi siswa tersimpan.',
        ]);
    }

    /**
     * Otomatisasi pembagian alokasi rombel ke ruang dan sesi secara proporsional.
     */
    public function autoAllocate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'exam_room_id' => 'required|exists:exam_rooms,id',
            'exam_session_id' => 'required|exists:exam_sessions,id',
        ]);

        $students = Student::where('classroom_id', $validated['classroom_id'])->orderBy('name')->get();

        DB::transaction(function () use ($students, $validated) {
            $seat = 1;
            foreach ($students as $student) {
                StudentExamAllocation::where('student_id', $student->id)->delete();

                StudentExamAllocation::create([
                    'student_id' => $student->id,
                    'exam_room_id' => $validated['exam_room_id'],
                    'exam_session_id' => $validated['exam_session_id'],
                    'seat_number' => str_pad((string) $seat++, 2, '0', STR_PAD_LEFT),
                ]);
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Otomatisasi pembagian ruang & sesi berhasil untuk '.count($students).' siswa.',
            ]);
        }

        return redirect()->back()->with('success', 'Otomatisasi pembagian ruang & sesi rombel berhasil.');
    }

    /**
     * Hapus alokasi sesi siswa.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $allocation = StudentExamAllocation::findOrFail($id);
        $allocation->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Alokasi sesi berhasil dihapus.',
            ]);
        }

        return redirect()->back()->with('success', 'Alokasi sesi berhasil dihapus.');
    }
}
