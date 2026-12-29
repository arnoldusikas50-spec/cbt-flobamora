<?php

namespace App\Http\Controllers;

use App\Exports\SurveiLaporanExport;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamSchedule;
use App\Services\DocumentPdfService;
use App\Services\SurveiProfilService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SurveiLaporanController extends Controller
{
    public function show(Request $request, int $scheduleId, SurveiProfilService $service): View|Response|BinaryFileResponse
    {
        $schedule = ExamSchedule::with(['questionBank.subject', 'sections.questionBank'])->findOrFail($scheduleId);

        // Guru hanya boleh melihat laporan survei untuk jadwal dari bank soal miliknya.
        $user = $request->user();
        if ($user && $user->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $ownerTeacherId = (int) ($schedule->questionBank?->teacher_id ?? 0);
            $currentTeacherId = (int) ($user->teacher?->id ?? 0);
            abort_if($currentTeacherId <= 0 || $ownerTeacherId !== $currentTeacherId, 403, 'Anda tidak memiliki akses ke laporan survei jadwal ini.');
        }

        $classroomId = $request->filled('classroom_id') ? (int) $request->input('classroom_id') : null;

        $laporan = [];
        foreach ($schedule->sections as $section) {
            if ($section->questionBank && $section->questionBank->isSurvey()) {
                $laporan[] = $service->ringkasanJadwalBank($schedule, $section->questionBank, $classroomId);
            }
        }

        $classrooms = Classroom::query()
            ->whereHas('students.attempts', fn ($q) => $q->where('exam_schedule_id', $schedule->id))
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        $selectedClassroom = $classroomId ? $classrooms->firstWhere('id', $classroomId) : null;

        if ($request->query('export') === 'excel') {
            $namaFile = 'laporan-survei-'.\Illuminate\Support\Str::slug($schedule->title).'.xlsx';
            $cakupan = $selectedClassroom ? $selectedClassroom->name : 'Semua Kelas / Sekolah';

            return Excel::download(
                new SurveiLaporanExport($laporan, (string) $schedule->title, $cakupan),
                $namaFile
            );
        }

        if ($request->query('export') === 'pdf') {
            $namaFile = 'laporan-survei-'.\Illuminate\Support\Str::slug($schedule->title).'.pdf';

            return app(DocumentPdfService::class)->download(
                view('documents.laporan_survei_pdf', [
                    'schedule' => $schedule,
                    'laporan' => $laporan,
                    'selectedClassroom' => $selectedClassroom,
                    'app' => AppSetting::instance(),
                ]),
                $namaFile
            );
        }

        return view('cbt.admin.laporan_survei', [
            'schedule' => $schedule,
            'laporan' => $laporan,
            'classrooms' => $classrooms,
            'selectedClassroomId' => $classroomId,
        ]);
    }
}
