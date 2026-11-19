<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProctorAllocationController extends Controller
{
    /**
     * Tampilkan halaman pembagian pengawas ruang ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $schedules = ExamSchedule::whereIn('status', ['active', 'draft'])->latest()->get();
        $selectedScheduleId = $request->input('schedule_id', $schedules->first()?->id);
        $selectedSchedule = $selectedScheduleId ? ExamSchedule::with('questionBank')->find($selectedScheduleId) : null;

        $rooms = ExamRoom::all();
        $sessions = ExamSession::all();
        $teachers = Teacher::orderBy('name')->get();

        $allocations = $selectedSchedule
            ? ExamProctorAllocation::with(['examRoom', 'examSession', 'teacher'])
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->get()
            : collect();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'schedules' => $schedules,
                    'selectedSchedule' => $selectedSchedule,
                    'allocations' => $allocations,
                    'rooms' => $rooms,
                    'sessions' => $sessions,
                    'teachers' => $teachers,
                ],
            ]);
        }

        return view('cbt.admin.exam.pengawas_ruang', compact(
            'schedules',
            'selectedSchedule',
            'allocations',
            'rooms',
            'sessions',
            'teachers'
        ));
    }

    /**
     * Tetapkan guru sebagai pengawas di jadwal, ruang, dan sesi tertentu.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'exam_schedule_id' => 'required|exists:exam_schedules,id',
            'exam_room_id' => 'required|exists:exam_rooms,id',
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'teacher_id' => 'required|exists:teachers,id',
        ]);

        $allocation = ExamProctorAllocation::updateOrCreate(
            [
                'exam_schedule_id' => $validated['exam_schedule_id'],
                'exam_room_id' => $validated['exam_room_id'],
                'exam_session_id' => $validated['exam_session_id'],
                'teacher_id' => $validated['teacher_id'],
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penugasan pengawas ruang berhasil disimpan.',
                'data' => $allocation,
            ], 201);
        }

        return redirect()->back()->with('success', 'Penugasan pengawas ruang berhasil disimpan.');
    }

    /**
     * Hapus penugasan pengawas.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $allocation = ExamProctorAllocation::findOrFail($id);
        $allocation->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penugasan pengawas berhasil dihapus.',
            ]);
        }

        return redirect()->back()->with('success', 'Penugasan pengawas berhasil dihapus.');
    }
}
