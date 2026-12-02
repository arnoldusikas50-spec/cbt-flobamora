<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProctorAllocationController extends Controller
{
    /**
     * Tampilkan halaman Pengawas Ruang ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $schedules = ExamSchedule::with('questionBank')->whereIn('status', ['active', 'draft'])->latest()->get();
        $selectedScheduleId = $request->input('schedule_id', $schedules->first()?->id);
        $selectedSchedule = $selectedScheduleId ? ExamSchedule::with('questionBank')->find($selectedScheduleId) : null;

        $rooms = ExamRoom::orderBy('name')->get();
        $sessions = ExamSession::orderBy('start_time')->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();

        $allocations = $selectedSchedule
            ? ExamProctorAllocation::with(['examRoom', 'examSession', 'teacher'])
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->get()
                ->sortBy([
                    fn ($a) => mb_strtolower($a->examRoom?->name ?? ''),
                    fn ($a) => $a->examSession?->start_time ?? '',
                    fn ($a) => mb_strtolower($a->teacher?->name ?? ''),
                ])
                ->values()
            : collect();

        // Pasangan ruang+sesi yang benar-benar dipakai siswa pada cakupan
        // jadwal terpilih (classrooms_scope bank soal). Dipakai untuk membatasi
        // pilihan di form dan menghitung cakupan penugasan.
        $classroomIds = array_values(array_filter(
            (array) ($selectedSchedule?->questionBank?->classrooms_scope ?? [])
        ));

        $usedPairs = StudentExamAllocation::with(['examRoom', 'examSession'])
            ->when($classroomIds !== [], fn ($q) => $q->whereHas(
                'student',
                fn ($s) => $s->whereIn('classroom_id', $classroomIds)
            ))
            ->get(['exam_room_id', 'exam_session_id'])
            ->unique(fn ($a) => $a->exam_room_id.'-'.$a->exam_session_id)
            ->sortBy(fn ($a) => ($a->examSession?->start_time ?? '99:99:99').'|'.mb_strtolower($a->examRoom?->name ?? ''))
            ->values();

        // Belum ada alokasi siswa: fallback ke semua kombinasi ruang×sesi agar
        // penugasan tetap bisa disiapkan sebelum pembagian siswa.
        if ($usedPairs->isEmpty()) {
            $usedPairs = $rooms->flatMap(fn ($room) => $sessions->map(fn ($session) => (object) [
                'exam_room_id' => $room->id,
                'exam_session_id' => $session->id,
                'examRoom' => $room,
                'examSession' => $session,
            ]))->values();
        }

        $coveredPairKeys = $allocations
            ->map(fn ($a) => $a->exam_room_id.'-'.$a->exam_session_id)
            ->flip();
        $pairCoverage = [
            'total' => $usedPairs->count(),
            'covered' => $usedPairs->filter(
                fn ($p) => $coveredPairKeys->has($p->exam_room_id.'-'.$p->exam_session_id)
            )->count(),
        ];
        $assignedTeacherIds = $allocations->pluck('teacher_id')->unique();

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
                    'usedPairs' => $usedPairs,
                    'pairCoverage' => $pairCoverage,
                    'assignedTeacherIds' => $assignedTeacherIds,
                ],
            ]);
        }

        return view('cbt.admin.exam.pengawas_ruang', compact(
            'schedules',
            'selectedSchedule',
            'allocations',
            'rooms',
            'sessions',
            'teachers',
            'usedPairs',
            'coveredPairKeys',
            'pairCoverage',
            'assignedTeacherIds'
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

        $schedule = ExamSchedule::findOrFail($validated['exam_schedule_id']);

        if (! in_array($schedule->status, ['draft', 'active'], true)) {
            return $this->storeError($request, 'Penugasan hanya dapat dilakukan pada jadwal berstatus draft atau aktif.');
        }

        if ($conflict = $this->findTeacherConflict($validated)) {
            return $this->storeError($request, $conflict);
        }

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
     * Perbarui data penugasan pengawas ruang.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $allocation = ExamProctorAllocation::findOrFail($id);

        $validated = $request->validate([
            'exam_schedule_id' => 'required|exists:exam_schedules,id',
            'exam_room_id' => 'required|exists:exam_rooms,id',
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'teacher_id' => 'required|exists:teachers,id',
        ]);

        $schedule = ExamSchedule::findOrFail($validated['exam_schedule_id']);

        if (! in_array($schedule->status, ['draft', 'active'], true)) {
            return $this->storeError($request, 'Penugasan hanya dapat diubah pada jadwal berstatus draft atau aktif.');
        }

        $duplicate = ExamProctorAllocation::where('id', '!=', $allocation->id)
            ->where('exam_schedule_id', $validated['exam_schedule_id'])
            ->where('exam_room_id', $validated['exam_room_id'])
            ->where('exam_session_id', $validated['exam_session_id'])
            ->where('teacher_id', $validated['teacher_id'])
            ->exists();

        if ($duplicate) {
            return $this->storeError($request, 'Guru ini sudah ditugaskan pada jadwal, ruang, dan sesi tersebut.');
        }

        if ($conflict = $this->findTeacherConflict($validated, $allocation->id)) {
            return $this->storeError($request, $conflict);
        }

        $allocation->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penugasan pengawas ruang berhasil diperbarui.',
                'data' => $allocation->fresh(['examRoom', 'examSession', 'teacher']),
            ]);
        }

        return redirect()->back()->with('success', 'Penugasan pengawas ruang berhasil diperbarui.');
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

    /**
     * Cari penugasan lain milik guru yang jendela waktunya bertumpuk dengan
     * permintaan ini. Jendela efektif = rentang tanggal jadwal + jam sesi (fallback
     * ke jam jadwal bila sesi tidak punya jam). Mengembalikan pesan error atau null.
     */
    private function findTeacherConflict(array $validated, ?int $ignoreAllocationId = null): ?string
    {
        $schedule = ExamSchedule::find($validated['exam_schedule_id']);
        $session = ExamSession::find($validated['exam_session_id']);
        $window = $this->effectiveWindow($schedule, $session);

        if ($window === null) {
            return null;
        }

        $conflict = ExamProctorAllocation::with(['schedule', 'examRoom', 'examSession'])
            ->where('teacher_id', $validated['teacher_id'])
            ->when($ignoreAllocationId !== null, fn ($q) => $q->where('id', '!=', $ignoreAllocationId))
            ->where(function ($q) use ($validated) {
                // Kecualikan baris yang persis sama (kasus updateOrCreate).
                $q->where('exam_schedule_id', '!=', $validated['exam_schedule_id'])
                    ->orWhere('exam_room_id', '!=', $validated['exam_room_id'])
                    ->orWhere('exam_session_id', '!=', $validated['exam_session_id']);
            })
            ->get()
            ->first(function ($a) use ($window) {
                $other = $this->effectiveWindow($a->schedule, $a->examSession);

                return $other !== null && $this->windowsOverlap($window, $other);
            });

        if (! $conflict) {
            return null;
        }

        $otherWindow = $this->effectiveWindow($conflict->schedule, $conflict->examSession);
        $dateLabel = $otherWindow['date_start']->isSameDay($otherWindow['date_end'])
            ? $otherWindow['date_start']->format('d/m')
            : $otherWindow['date_start']->format('d/m').'–'.$otherWindow['date_end']->format('d/m');

        return sprintf(
            'Guru ini sudah ditugaskan sebagai pengawas pada %s · %s · %s (%s %s–%s) yang waktunya bertumpuk.',
            $conflict->schedule?->title ?? 'jadwal lain',
            $conflict->examRoom?->name ?? 'ruang',
            $conflict->examSession?->name ?? 'sesi',
            $dateLabel,
            $otherWindow['time_start']->format('H:i'),
            $otherWindow['time_end']->format('H:i')
        );
    }

    /**
     * Jendela waktu efektif sebuah penugasan: rentang tanggal dari jadwal,
     * jam dari sesi (atau jam jadwal bila sesi tidak mengisi jam).
     *
     * @return array{date_start: Carbon, date_end: Carbon, time_start: Carbon, time_end: Carbon}|null
     */
    private function effectiveWindow(?ExamSchedule $schedule, ?ExamSession $session): ?array
    {
        if (! $schedule?->start_time || ! $schedule?->end_time) {
            return null;
        }

        $startTime = $session?->start_time
            ? Carbon::parse($session->start_time)->format('H:i:s')
            : $schedule->start_time->format('H:i:s');
        $endTime = $session?->end_time
            ? Carbon::parse($session->end_time)->format('H:i:s')
            : $schedule->end_time->format('H:i:s');

        return [
            'date_start' => $schedule->start_time->copy()->startOfDay(),
            'date_end' => $schedule->end_time->copy()->startOfDay(),
            'time_start' => Carbon::parse('2000-01-01 '.$startTime),
            'time_end' => Carbon::parse('2000-01-01 '.$endTime),
        ];
    }

    private function windowsOverlap(array $a, array $b): bool
    {
        $datesOverlap = $a['date_start']->lte($b['date_end']) && $b['date_start']->lte($a['date_end']);
        $timesOverlap = $a['time_start']->lt($b['time_end']) && $b['time_start']->lt($a['time_end']);

        return $datesOverlap && $timesOverlap;
    }

    private function storeError(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message)->withInput();
    }
}
