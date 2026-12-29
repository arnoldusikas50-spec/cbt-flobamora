<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamSchedule;
use App\Services\DocumentPdfService;
use App\Services\SurveiProfilService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SurveiLaporanController extends Controller
{
    public function show(Request $request, int $scheduleId, SurveiProfilService $service): View|Response
    {
        $schedule = ExamSchedule::with(['questionBank.subject', 'sections.questionBank'])->findOrFail($scheduleId);
        $classroomId = $request->filled('classroom_id') ? (int) $request->input('classroom_id') : null;

        $laporan = [];
        foreach ($schedule->sections as $section) {
            if ($section->questionBank && $section->questionBank->isSurvey()) {
                $laporan[] = $service->ringkasanJadwalBank($schedule, $section->questionBank, $classroomId);
            }
        }

        $classrooms = Classroom::query()
            ->whereHas('students.examAttempts', fn ($q) => $q->where('exam_schedule_id', $schedule->id))
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        $selectedClassroom = $classroomId ? $classrooms->firstWhere('id', $classroomId) : null;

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
