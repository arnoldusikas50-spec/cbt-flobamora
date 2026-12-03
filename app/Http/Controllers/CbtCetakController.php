<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use App\Services\DocumentRosterService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

/**
 * CbtCetakController
 * Handles CBT Official Printing & Document Generation matching CI4 UI/UX parity.
 */
class CbtCetakController extends Controller
{
    protected DocumentRosterService $roster;

    public function __construct(DocumentRosterService $roster)
    {
        $this->roster = $roster;
    }

    /**
     * Main print options hub (Pusat Cetak Dokumen)
     */
    public function index(Request $request): View
    {
        // View hanya merender grid dokumen; tidak ada data master yang dipakai.
        return view('cbt.admin.cetak');
    }

    /**
     * Cetak Kartu Peserta
     */
    public function kartuPeserta(Request $request): View
    {
        $classes = Classroom::orderBy('name')->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $app = AppSetting::instance();

        $kop = Session::get('cbt_kop_kartu', [
            'header_1' => 'KARTU PESERTA ASESMEN',
            'header_2' => strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER'),
            'header_3' => 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1),
            'header_4' => $app->namaSekolah(),
            'tanggal' => format_tanggal_id(now()),
        ]);

        return view('cbt.cetak.kartu', compact('classes', 'rooms', 'app', 'kop'));
    }

    /**
     * Cetak Kartu Meja Peserta
     */
    public function kartuMeja(Request $request): View
    {
        $classes = Classroom::orderBy('name')->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $app = AppSetting::instance();

        $kop = Session::get('cbt_kop_kartu_meja', [
            'header_1' => 'KARTU MEJA PESERTA',
            'header_2' => strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER'),
            'header_3' => 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1),
            'header_4' => $app->namaSekolah(),
            'tanggal' => format_tanggal_id(now()),
        ]);

        return view('cbt.cetak.kartumeja', compact('classes', 'rooms', 'app', 'kop'));
    }

    /**
     * Cetak Daftar Hadir Peserta
     */
    public function absenPeserta(Request $request): View
    {
        $classes = Classroom::orderBy('name')->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $sessions = ExamSession::orderBy('name')->get();
        $schedules = ExamSchedule::with(['questionBank.subject'])->latest()->get();
        $app = AppSetting::instance();

        return view('cbt.cetak.absen', compact('classes', 'rooms', 'sessions', 'schedules', 'app'));
    }

    /**
     * Cetak Berita Acara Pelaksanaan
     */
    public function beritaAcara(Request $request): View
    {
        $classes = Classroom::orderBy('name')->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $sessions = ExamSession::orderBy('name')->get();
        $schedules = ExamSchedule::with(['questionBank.subject'])->latest()->get();
        $app = AppSetting::instance();

        return view('cbt.cetak.beritaacara', compact('classes', 'rooms', 'sessions', 'schedules', 'app'));
    }

    /**
     * Cetak Pakta Integritas
     */
    public function paktaIntegritas(Request $request): View
    {
        $schedules = ExamSchedule::with(['questionBank.subject'])->latest()->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $app = AppSetting::instance();
        $user = auth()->user();

        return view('cbt.cetak.paktaintegritas', compact('schedules', 'rooms', 'app', 'user'));
    }

    /**
     * Cetak Data / Daftar Peserta Ujian
     */
    public function pesertaUjian(Request $request, string $mode = '1'): View
    {
        $schedules = ExamSchedule::with(['questionBank.subject'])->latest()->get();
        $classes = Classroom::orderBy('name')->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $app = AppSetting::instance();

        return view('cbt.cetak.pesertaujian', compact('schedules', 'classes', 'rooms', 'app', 'mode'));
    }

    /**
     * Cetak Kartu Pengawas Ruang
     */
    public function kartuPengawas(Request $request): View
    {
        $teachers = User::whereIn('role', ['panitia', 'pengawas'])
            ->orderBy('name')
            ->get();
        $app = AppSetting::instance();

        $kop = Session::get('cbt_kop_pengawas', [
            'header_1' => 'KARTU PENGAWAS RUANG',
            'header_2' => strtoupper($app->app_name ?? 'SUMATIF AKHIR SEMESTER'),
            'header_3' => 'TAHUN PELAJARAN ' . date('Y') . '/' . (date('Y') + 1),
            'header_4' => $app->namaSekolah(),
            'tanggal' => format_tanggal_id(now()),
        ]);

        return view('cbt.cetak.kartupengawas', compact('teachers', 'app', 'kop'));
    }

    /**
     * Cetak Jadwal Pengawas
     */
    public function pengawas(Request $request): View
    {
        $schedules = ExamSchedule::with(['questionBank.subject'])->latest()->get();
        $rooms = ExamRoom::orderBy('name')->get();
        $app = AppSetting::instance();

        return view('cbt.cetak.pengawas', compact('schedules', 'rooms', 'app'));
    }

    /**
     * AJAX endpoint to fetch student data for Kartu Peserta and Kartu Meja
     */
    public function getSiswaData(Request $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id') ?: $request->input('mapel');
        $kelasId = $request->input('kelas_id') ?: $request->input('kelas');
        $roomId = $request->input('room_id') ?: $request->input('ruang');
        $sessionId = $request->input('session_id') ?: $request->input('sesi');

        $schedule = !empty($scheduleId) ? ExamSchedule::with(['questionBank'])->find($scheduleId) : null;

        $query = Student::query()
            ->with(['classroom', 'user', 'studentExamAllocations.examRoom', 'studentExamAllocations.examSession']);

        $cakupanKelas = array_values(array_filter((array) ($schedule?->questionBank?->classrooms_scope ?? [])));
        if ($cakupanKelas !== []) {
            $query->whereIn('classroom_id', $cakupanKelas);
        }

        if (!empty($kelasId)) {
            $query->where('classroom_id', $kelasId);
        }

        if (!empty($roomId) || !empty($sessionId)) {
            $query->whereHas('studentExamAllocations', function ($q) use ($roomId, $sessionId) {
                if (!empty($roomId)) {
                    $q->where('exam_room_id', $roomId);
                }
                if (!empty($sessionId)) {
                    $q->where('exam_session_id', $sessionId);
                }
            });
        }

        $students = $query->orderBy('name')->get();

        $data = $students->map(function (Student $s) use ($roomId, $sessionId) {
            $alloc = $s->studentExamAllocations;
            $selectedAlloc = ($roomId || $sessionId)
                ? $alloc->first(fn ($a) => (!$roomId || $a->exam_room_id == $roomId) && (!$sessionId || $a->exam_session_id == $sessionId))
                : $alloc->sortByDesc('id')->first();

            $roomName = $selectedAlloc?->examRoom?->name ?? 'Ruang 1';
            $sessionName = $selectedAlloc?->examSession?->name ?? 'Sesi 1';
            $seatNumber = $selectedAlloc?->seat_number ?? '-';

            // Resolve photo URL
            $photo = $s->photo ? asset('storage/' . $s->photo) : asset('assets/img/profile-default.png');

            return [
                'id' => $s->id,
                'nama' => $s->name,
                'nomor_peserta' => $s->participant_number ?: ($s->nis ?: '-'),
                'nis' => $s->nis ?: '',
                'nisn' => $s->nisn ?: '',
                'nama_kelas' => $s->classroom?->name ?? '-',
                'ruang_kelas' => $roomName,
                'sesi_kelas' => $sessionName,
                'kode_ruang' => $roomName,
                'kode_sesi' => $sessionName,
                'nomor_meja' => $seatNumber,
                'foto' => $photo,
                'username' => $s->user?->username ?: ($s->nis ?: '-'),
                'password' => $s->nis ?: '123456',
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'siswa' => $data,
            ],
        ]);
    }

    /**
     * AJAX endpoint to fetch presence roster for Daftar Hadir
     */
    public function getAbsenData(Request $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id') ?: $request->input('mapel');
        $roomId = $request->input('room_id') ?: $request->input('ruang');
        $sessionId = $request->input('session_id') ?: $request->input('sesi');
        $kelasId = $request->input('kelas_id') ?: $request->input('kelas');

        $schedule = !empty($scheduleId) ? ExamSchedule::with(['questionBank.subject'])->find($scheduleId) : null;
        $room = !empty($roomId) ? ExamRoom::find($roomId) : null;
        $session = !empty($sessionId) ? ExamSession::find($sessionId) : null;
        $classroom = !empty($kelasId) ? Classroom::find($kelasId) : null;
        $app = AppSetting::instance();

        // Get students — cakupan kelas jadwal diterapkan agar daftar hadir konsisten
        // dengan roster Berita Acara/laporan harian.
        $query = Student::query()
            ->with(['classroom', 'studentExamAllocations.examRoom', 'studentExamAllocations.examSession']);

        $cakupanKelas = array_values(array_filter((array) ($schedule?->questionBank?->classrooms_scope ?? [])));
        if ($cakupanKelas !== []) {
            $query->whereIn('classroom_id', $cakupanKelas);
        }

        if (!empty($kelasId)) {
            $query->where('classroom_id', $kelasId);
        }

        if (!empty($roomId) || !empty($sessionId)) {
            $query->whereHas('studentExamAllocations', function ($q) use ($roomId, $sessionId) {
                if (!empty($roomId)) {
                    $q->where('exam_room_id', $roomId);
                }
                if (!empty($sessionId)) {
                    $q->where('exam_session_id', $sessionId);
                }
            });
        }

        $students = $query->orderBy('name')->get();

        // Get proctors assigned to this schedule & room
        $proctors = [];
        if ($schedule && $room) {
            $proctorAlloc = ExamProctorAllocation::with(['teacher', 'examSession'])
                ->where('exam_schedule_id', $schedule->id)
                ->where('exam_room_id', $room->id)
                ->when($sessionId, fn ($q) => $q->where('exam_session_id', $sessionId))
                ->get();
            foreach ($proctorAlloc as $pa) {
                $proctors[] = [
                    'nama' => $pa->teacher?->name ?? 'Pengawas Ruang',
                    'nip' => $pa->teacher?->nip ?? '-',
                    'sesi' => $pa->examSession?->name,
                ];
            }
        }
        if (empty($proctors)) {
            $proctors[] = [
                'nama' => $app->proctor_name ?: '..........................................',
                'nip' => $app->proctor_nip ?: '..........................................',
            ];
        }

        $studentList = $students->map(function (Student $s, int $idx) use ($roomId, $sessionId) {
            $alloc = $s->studentExamAllocations;
            $selectedAlloc = ($roomId || $sessionId)
                ? $alloc->first(fn ($a) => (!$roomId || $a->exam_room_id == $roomId) && (!$sessionId || $a->exam_session_id == $sessionId))
                : $alloc->sortByDesc('id')->first();

            return [
                'no' => $idx + 1,
                'id' => $s->id,
                'nomor_peserta' => $s->participant_number ?: ($s->nis ?: '-'),
                'nis' => $s->nis ?: '',
                'nisn' => $s->nisn ?: '',
                'nama' => $s->name,
                'kelas' => $s->classroom?->name ?? '-',
                'meja' => $selectedAlloc?->seat_number ?? '-',
                'ruang' => $selectedAlloc?->examRoom?->name ?? '-',
                'sesi' => $selectedAlloc?->examSession?->name ?? '-',
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule ? [
                    'id' => $schedule->id,
                    'title' => $schedule->title,
                    'subject' => $schedule->questionBank?->subject?->name ?? ($schedule->title ?? 'Mata Pelajaran'),
                    'start_time' => $schedule->start_time?->format('H:i') ?? '08:00',
                    'end_time' => $schedule->end_time?->format('H:i') ?? '10:00',
                    'date' => format_hari_tanggal_id($schedule->start_time ?? now()),
                ] : null,
                'room' => $room?->name ?? 'Semua Ruang',
                'classroom' => $classroom?->name,
                'session' => $session?->name ?? 'Semua Sesi',
                'proctors' => $proctors,
                'students' => $studentList,
                'total' => count($studentList),
            ],
        ]);
    }

    /**
     * AJAX endpoint to fetch data for Berita Acara
     */
    public function getBeritaData(Request $request): JsonResponse
    {
        $scheduleId = $request->input('schedule_id') ?: $request->input('mapel');
        $roomId = $request->input('room_id') ?: $request->input('ruang');
        $sessionId = $request->input('session_id') ?: $request->input('sesi');
        $kelasId = $request->input('kelas_id') ?: $request->input('kelas');

        $schedule = !empty($scheduleId) ? ExamSchedule::with(['questionBank.subject'])->find($scheduleId) : null;
        $room = !empty($roomId) ? ExamRoom::find($roomId) : null;
        $session = !empty($sessionId) ? ExamSession::find($sessionId) : null;
        $classroom = !empty($kelasId) ? Classroom::find($kelasId) : null;
        $app = AppSetting::instance();

        // Query students — cakupan kelas jadwal diterapkan (lihat getAbsenData).
        $query = Student::query();
        $cakupanKelas = array_values(array_filter((array) ($schedule?->questionBank?->classrooms_scope ?? [])));
        if ($cakupanKelas !== []) {
            $query->whereIn('classroom_id', $cakupanKelas);
        }
        if (!empty($kelasId)) {
            $query->where('classroom_id', $kelasId);
        }
        if (!empty($roomId) || !empty($sessionId)) {
            $query->whereHas('studentExamAllocations', function ($q) use ($roomId, $sessionId) {
                if (!empty($roomId)) {
                    $q->where('exam_room_id', $roomId);
                }
                if (!empty($sessionId)) {
                    $q->where('exam_session_id', $sessionId);
                }
            });
        }
        $students = $query->get();
        $totalRegistered = $students->count();

        // Proctor info — kumpulkan semua pengawas yang ditugaskan pada jadwal+ruang+sesi
        $proctorName = $app->proctor_name ?: '..........................................';
        $proctorNip = $app->proctor_nip ?: '..........................................';
        $proctorList = [];

        if ($schedule && $room) {
            $allocs = ExamProctorAllocation::with(['teacher', 'examSession'])
                ->where('exam_schedule_id', $schedule->id)
                ->where('exam_room_id', $room->id)
                ->when($sessionId, fn ($q) => $q->where('exam_session_id', $sessionId))
                ->get();
            foreach ($allocs as $alloc) {
                if ($alloc->teacher) {
                    $proctorList[] = [
                        'nama' => $alloc->teacher->name,
                        'nip' => $alloc->teacher->nip ?: '-',
                        'sesi' => $alloc->examSession?->name,
                    ];
                }
            }
            if ($proctorList !== []) {
                $proctorName = implode(', ', array_column($proctorList, 'nama'));
                $proctorNip = implode(', ', array_unique(array_filter(array_column($proctorList, 'nip'), fn ($n) => $n !== '-'))) ?: '-';
            }
        }

        $scopeIds = array_values(array_filter((array) ($schedule?->questionBank?->classrooms_scope ?? [])));
        $classNames = $classroom
            ? $classroom->name
            : ($scopeIds !== []
                ? Classroom::whereIn('id', $scopeIds)->orderBy('name')->pluck('name')->implode(', ')
                : '-');

        $startTimeRef = $schedule?->start_time ?? now();

        return response()->json([
            'success' => true,
            'data' => [
                'schedule' => $schedule ? [
                    'id' => $schedule->id,
                    'title' => $schedule->title,
                    'subject' => $schedule->questionBank?->subject?->name ?? $schedule->title,
                    'date' => format_tanggal_id($startTimeRef),
                    'day' => format_tanggal_id($startTimeRef, 'l'),
                    'tgl' => format_tanggal_id($startTimeRef, 'd'),
                    'month' => format_tanggal_id($startTimeRef, 'F'),
                    'year' => format_tanggal_id($startTimeRef, 'Y'),
                    'duration_minutes' => $schedule->duration_minutes ?? 60,
                    'class_names' => $classNames,
                    'start_time' => $schedule->start_time?->format('H:i') ?? '08:00',
                    'end_time' => $schedule->end_time?->format('H:i') ?? '10:00',
                ] : null,
                'room' => $room?->name ?? 'Semua Ruang',
                'classroom' => $classroom?->name,
                'session' => $session?->name ?? 'Semua Sesi',
                'total_registered' => $totalRegistered,
                'total_present' => $totalRegistered,
                'total_absent' => 0,
                'absent_students' => [],
                'proctor_name' => $proctorName,
                'proctor_nip' => $proctorNip,
                'proctor_list' => $proctorList,
            ],
        ]);
    }

    /**
     * AJAX endpoint jadwal penugasan pengawas per jadwal+ruang+sesi (untuk Cetak Jadwal Pengawas)
     */
    public function getJadwalPengawas(Request $request): JsonResponse
    {
        $allocations = ExamProctorAllocation::with([
                'schedule.questionBank.subject',
                'examRoom',
                'examSession',
                'teacher',
            ])
            ->whereHas('schedule', fn ($q) => $q->whereIn('status', ['active', 'completed']))
            ->orderBy('exam_schedule_id')
            ->get();

        $rows = $allocations
            ->filter(fn ($a) => $a->schedule && $a->examRoom && $a->examSession)
            ->map(fn ($a) => [
                'schedule_id' => $a->exam_schedule_id,
                'schedule_title' => $a->schedule->title,
                'subject' => $a->schedule->questionBank?->subject?->name ?? $a->schedule->title,
                'date' => format_tanggal_id($a->schedule->start_time, 'l, d/m/Y'),
                'start_time' => $a->schedule->start_time?->format('H:i'),
                'end_time' => $a->schedule->end_time?->format('H:i'),
                'room_id' => $a->exam_room_id,
                'room_name' => $a->examRoom->name,
                'session_id' => $a->exam_session_id,
                'session_name' => $a->examSession->name,
                'teacher_id' => $a->teacher_id,
                'nama' => $a->teacher?->name ?? 'Pengawas Ruang',
                'nip' => $a->teacher?->nip,
            ])
            ->values()
            ->all();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * AJAX endpoint to fetch list of teachers/proctors for Kartu Pengawas
     */
    public function getPengawasData(Request $request): JsonResponse
    {
        $teachers = User::whereIn('role', ['panitia', 'pengawas'])
            ->orderBy('name')
            ->get();

        $app = AppSetting::instance();

        $data = $teachers->map(function (User $u) use ($app) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'nip' => $u->nip ?: '-',
                'username' => $u->username ?: ($u->nip ?: '-'),
                'password' => $u->nip ?: '123456',
                'role' => ucfirst($u->role),
                'photo' => $u->photo ? asset('storage/' . $u->photo) : asset('assets/img/profile-default.png'),
                'school' => $app->namaSekolah(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Save Kop Header settings via AJAX
     */
    public function saveKop(Request $request): JsonResponse
    {
        $type = $request->input('type', 'kartu');
        $sessionKey = 'cbt_kop_' . $type;

        $kopData = [
            'header_1' => $request->input('header_1', ''),
            'header_2' => $request->input('header_2', ''),
            'header_3' => $request->input('header_3', ''),
            'header_4' => $request->input('header_4', ''),
            'tanggal' => $request->input('tanggal', format_tanggal_id(now())),
        ];

        Session::put($sessionKey, $kopData);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan kop berhasil disimpan.',
            'data' => $kopData,
        ]);
    }
}
