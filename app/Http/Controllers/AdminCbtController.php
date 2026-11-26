<?php

namespace App\Http\Controllers;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ProctorScope;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminCbtController extends Controller
{
    /**
     * CBT Admin Dashboard.
     */
    public function dashboard(): View
    {
        $totalBanks = QuestionBank::count();
        $totalQuestions = Question::count();
        $totalSchedules = ExamSchedule::count();
        $activeSchedules = ExamSchedule::where('status', 'active')->count();
        $todayAttempts = ExamAttempt::whereDate('created_at', Carbon::today())->count();

        // Sesi yang sudah selesai & yang masih berjalan hari ini — dipisahkan dari
        // "total attempt hari ini" supaya angka di dasbor tidak ambigu: satu orang
        // yang mulai ujian yesterday lalu menyelesaikannya hari ini tetap dihitung
        // sebagai "mulai", bukan "selesai".
        $completedToday = ExamAttempt::where('status', 'completed')
            ->whereDate('created_at', Carbon::today())->count();
        $runningAttempts = ExamAttempt::where('status', 'in_progress')->count();
        $totalStudents = Student::count();

        // Data grafik dasbor (ApexCharts). Dihitung di server, bukan lewat endpoint AJAX:
        // layar admin harus tetap berisi saat lab tidak punya jalur ke internet.
        $tujuhHari = collect(range(6, 0))->map(fn (int $mundur) => Carbon::today()->subDays($mundur));

        $attemptPerHari = ExamAttempt::query()
            ->where('created_at', '>=', $tujuhHari->first()->copy()->startOfDay())
            ->selectRaw('DATE(created_at) AS tanggal, COUNT(*) AS jumlah')
            ->groupBy('tanggal')
            ->pluck('jumlah', 'tanggal');

        $trenUjian = $tujuhHari->map(fn (Carbon $tanggal) => [
            'label' => $tanggal->translatedFormat('d M'),
            'jumlah' => (int) ($attemptPerHari[$tanggal->toDateString()] ?? 0),
        ])->values();

        // Tujuh hari sebelumnya — dipakai sebagai pembanding ("naik/turun dari
        // periode lalu") pada kartu grafik aktivitas.
        $periodeLalu = ExamAttempt::query()
            ->where('created_at', '>=', $tujuhHari->first()->copy()->subDays(7)->startOfDay())
            ->where('created_at', '<', $tujuhHari->first()->copy()->startOfDay())
            ->count();

        $statusJadwal = ExamSchedule::query()
            ->selectRaw('status, COUNT(*) AS jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        // Jadwal aktif yang paling dekat — kartu hero menampilkan sisa waktunya.
        $nextSchedule = ExamSchedule::query()
            ->where('status', 'active')
            ->where('end_time', '>=', Carbon::now())
            ->orderBy('start_time')
            ->first(['id', 'title', 'token', 'start_time', 'end_time']);

        $recentSchedules = ExamSchedule::with('questionBank')
            ->withCount('attempts')
            ->latest()
            ->limit(5)
            ->get();

        // Log aktivitas terkini (audit trail) — dipakai panel "Log Aktivitas" di dasbor.
        // Jejak login peserta bersifat lintas sekolah, jadi hanya peran yang juga
        // boleh membuka halaman Log Aktivitas (cbt.role: admin, guru, panitia) yang
        // melihatnya. Pengawas tetap boleh masuk dasbor, tapi tanpa log global.
        $bolehLihatLog = auth()->user()?->hasRole(['admin', 'guru', 'panitia']) ?? false;

        $recentLogs = $bolehLihatLog
            ? ExamActivityLog::with(['student.classroom', 'examAttempt.examSchedule'])
                ->latest('occurred_at')
                ->limit(6)
                ->get()
            : collect();

        // Pengumuman terkini — model baru (tabel announcements).
        $recentAnnouncements = Announcement::with('author')
            ->withCount(['rootComments as comments_count'])
            ->latest()
            ->limit(5)
            ->get();

        // Sapaan penyambu di hero dasbor: mengikuti jam server (config app.timezone),
        // bukan jam dinding perangkat — kalimat "selamat malam" saatserver masih
        // siang membuat dasbor terasa salah.
        $jam = Carbon::now()->hour;
        $sapaan = match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('cbt.admin.dashboard', compact(
            'totalBanks',
            'totalQuestions',
            'totalSchedules',
            'activeSchedules',
            'todayAttempts',
            'completedToday',
            'runningAttempts',
            'totalStudents',
            'trenUjian',
            'periodeLalu',
            'statusJadwal',
            'nextSchedule',
            'recentSchedules',
            'recentLogs',
            'recentAnnouncements',
            'bolehLihatLog',
            'sapaan'
        ));
    }

    /**
     * Bank Soal Management Page.
     */
    public function bankSoal(Request $request): View
    {
        $query = QuestionBank::with(['subject', 'teacher', 'kartuSoal', 'examType', 'examSchedules.attempts'])
            ->withCount('questions')
            // CI4 memaksa id_guru milik sesi pada daftar bank (Cbtbanksoal::index); tanpa
            // lingkup ini, filter `guru` di URL cukup dipakai untuk membaca bank guru lain.
            ->dapatDilihat($request->user());

        if ($request->filled('guru')) {
            $query->where('teacher_id', $request->input('guru'));
        }
        if ($request->filled('mapel')) {
            $query->where('subject_id', $request->input('mapel'));
        }
        if ($request->filled('level')) {
            $query->where('level', $request->input('level'));
        }
        if ($request->filled('subtes')) {
            $query->where('subtes_code', $request->input('subtes'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $banks = $query->latest()->paginate(15)->withQueryString();
        $teachers = Teacher::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }

        $examTypes = ExamType::where('is_active', true)->get();
        $kartuSoals = Kartusoal::orderBy('judul')->get();
        $setting = AppSetting::instance();

        $subtesOptions = [
            'GENERAL' => 'General / Mata Pelajaran Reguler',
            'BIN' => 'Bahasa Indonesia',
            'MTK' => 'Matematika',
            'BING' => 'Bahasa Inggris',
            'FIS' => 'Fisika',
            'KIM' => 'Kimia',
            'BIO' => 'Biologi',
            'GEO' => 'Geografi',
            'EKO' => 'Ekonomi',
            'SEJ' => 'Sejarah',
            'SOS' => 'Sosiologi',
            'PPN' => 'Pendidikan Pancasila',
            'INF' => 'Informatika',
            'KEAHLIAN' => 'Mapel Keahlian SMK',
            'VERBAL' => 'Penalaran Verbal (Analogi, Analitis, Sinonim)',
            'KUANTITATIF' => 'Penalaran Kuantitatif (Deret & Aljabar)',
            'LOGIS' => 'Penalaran Logis & Spasial (Silogisme, Pola)',
            'LITERASI' => 'Literasi Membaca (Bahasa Indonesia / Inggris)',
            'NUMERASI' => 'Literasi Numerasi & Data',
        ];

        // URL aksi untuk JS: selalu dari route(), tidak dirakit dengan string di view.
        $endpoints = [
            'copyBank' => route('cbt.question_banks.copy', ['id' => '__ID__']),
            'destroyBank' => route('cbt.question_banks.destroy', ['id' => '__ID__']),
            'bulkDelete' => route('cbt.question_banks.bulk_delete'),
            'restore' => route('cbt.question_banks.restore_backup'),
        ];

        return view('cbt.admin.bank_soal', compact(
            'banks',
            'teachers',
            'subjects',
            'classrooms',
            'levels',
            'examTypes',
            'kartuSoals',
            'setting',
            'subtesOptions',
            'endpoints'
        ));
    }

    /**
     * Jadwal Ujian Management Page (Paritas CI4 Cbtjadwal::index).
     */
    public function jadwal(Request $request): View
    {
        $mode = (string) $request->input('mode', '1'); // 1: List, 2: Grid
        $type = (string) $request->input('type', '0'); // 0: Semua, 1: Guru, 2: Mapel, 3: Level
        $filterId = $request->input('id');
        $search = trim((string) ($request->input('q') ?: $request->input('search', '')));
        $jenisFilter = (int) $request->input('id_jenis', 0);
        $levelFilter = (string) $request->input('level', '');

        $tpActive = AcademicYear::where('is_active', true)->first();
        $smtActive = AcademicSemester::where('is_active', true)->first();

        $query = ExamSchedule::with([
                'questionBank.subject',
                'questionBank.teacher',
                'questionBank.questions',
                'examType',
                'academicYear',
                'academicSemester',
                'proctorAllocations',
            ])
            ->withCount(['attempts', 'results'])
            ->latest('start_time');

        // Filter role guru: hanya bank soal miliknya. Guru tanpa profil Teacher
        // melihat bank yang belum ditugaskan (teacher_id NULL) supaya daftar jadwal
        // tetap dapat dibaca — halaman ini hanya-baca untuk guru.
        $user = $request->user();
        if ($user && $user->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $query->whereHas('questionBank', function ($qb) use ($user) {
                $qb->where('teacher_id', $user->teacher?->id);
            });
        }

        // Filter berdasarkan Type CI4
        if ($type === '1' && $filterId) {
            $query->whereHas('questionBank', fn ($qb) => $qb->where('teacher_id', (int) $filterId));
        } elseif ($type === '2' && $filterId) {
            $query->whereHas('questionBank', fn ($qb) => $qb->where('subject_id', (int) $filterId));
        } elseif ($type === '3' && $filterId) {
            $query->whereHas('questionBank', fn ($qb) => $qb->where('level', (string) $filterId));
        }

        if ($jenisFilter > 0) {
            $query->where('exam_type_id', $jenisFilter);
        }

        if ($levelFilter !== '') {
            $query->whereHas('questionBank', fn ($qb) => $qb->where('level', $levelFilter));
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('token', 'like', "%{$search}%")
                    ->orWhereHas('questionBank', function ($qb) use ($search) {
                        $qb->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $schedules = $query->paginate(15)->withQueryString();

        // Hitung status kode warna CI4 untuk tiap item jadwal
        $now = now();
        foreach ($schedules as $s) {
            $startDay = $s->start_time;
            $endDay = $s->end_time;
            $attempts = (int) $s->attempts_count;
            $results = (int) $s->results_count;

            if ($s->status !== 'active') {
                $s->color_class = 'text-secondary';
                $s->status_desc = 'Tidak aktif';
            } elseif ($now->lt($startDay)) {
                $s->color_class = 'text-info';
                $s->status_desc = 'Belum waktu jadwal';
            } elseif ($now->gt($endDay)) {
                if ($results > 0) {
                    $s->color_class = 'text-success';
                    $s->status_desc = 'Selesai, sudah rekap nilai';
                } elseif ($attempts > 0) {
                    $s->color_class = 'text-danger';
                    $s->status_desc = 'Selesai, belum rekap nilai';
                } else {
                    $s->color_class = 'text-warning';
                    $s->status_desc = 'Belum ada Siswa Login';
                }
            } else {
                if ($attempts > 0) {
                    $s->color_class = 'text-primary';
                    $s->status_desc = 'Sedang dilaksanakan / Aktif';
                } else {
                    $s->color_class = 'text-warning';
                    $s->status_desc = 'Belum ada Siswa Login';
                }
            }

            // Alokasi status
            $s->is_alokasi = $s->proctorAllocations->count() > 0 || (int) $s->jam_ke > 0;
        }

        $levels = ['10', '11', '12'];
        $mapels = Subject::orderBy('name')->get();
        $gurus = Teacher::orderBy('name')->get();
        $examTypes = ExamType::orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $academicSemesters = AcademicSemester::orderBy('semester')->get();
        $banks = QuestionBank::dapatDilihat($user)->orderBy('code')->get();

        return view('cbt.admin.jadwal', [
            'schedules'         => $schedules,
            'banks'             => $banks,
            'examTypes'         => $examTypes,
            'academicYears'     => $academicYears,
            'academicSemesters' => $academicSemesters,
            'tp_active'         => $tpActive,
            'smt_active'        => $smtActive,
            'canManage'         => (bool) $user?->hasRole(['admin', 'panitia']),
            'mode'              => $mode,
            'type'              => $type,
            'filter_id'         => $filterId,
            'search'            => $search,
            'levels'            => $levels,
            'mapels'            => $mapels,
            'gurus'             => $gurus,
        ]);
    }

    /**
     * Halaman form tambah jadwal ujian baru.
     */
    public function jadwalCreate(Request $request): View
    {
        return $this->renderJadwalForm($request);
    }

    /**
     * Halaman form ubah jadwal ujian.
     */
    public function jadwalEdit(Request $request, int $id): View
    {
        $schedule = ExamSchedule::findOrFail($id);

        return $this->renderJadwalForm($request, $schedule);
    }

    /**
     * Data bersama untuk halaman form tambah/ubah jadwal ujian.
     */
    private function renderJadwalForm(Request $request, ?ExamSchedule $schedule = null): View
    {
        $tpActive = AcademicYear::where('is_active', true)->first();
        $smtActive = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.jadwal_form', [
            'schedule'          => $schedule,
            'banks'             => QuestionBank::dapatDilihat($request->user())->with('subject')->orderBy('code')->get(),
            'examTypes'         => ExamType::orderBy('name')->get(),
            'academicYears'     => AcademicYear::orderByDesc('year')->get(),
            'academicSemesters' => AcademicSemester::orderBy('semester')->get(),
            'tp_active'         => $tpActive,
            'smt_active'        => $smtActive,
        ]);
    }

    /**
     * Live Proctor Monitor Page.
     */
    public function pengawas(Request $request): View
    {
        $scope = ProctorScope::resolve($request->user());

        $schedules = ExamSchedule::with('questionBank')
            ->whereIn('status', ['active', 'draft'])
            ->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0]))
            ->latest()
            ->get();

        $selectedScheduleId = $request->input('schedule_id', $schedules->first()?->id);

        abort_unless(
            $selectedScheduleId === null || $schedules->contains('id', (int) $selectedScheduleId),
            403,
            'Jadwal tersebut tidak menjadi penugasan Anda.'
        );

        $selectedSchedule = $selectedScheduleId ? ExamSchedule::with('questionBank')->find($selectedScheduleId) : null;

        $pairs = $selectedSchedule ? $scope->pairsForSchedule($selectedSchedule->id) : [];

        return view('cbt.admin.pengawas', [
            'schedules' => $schedules,
            'selectedSchedule' => $selectedSchedule,
            'scopeLimited' => ! $scope->unrestricted,
            'canManageTimer' => $request->user()->hasRole(['admin', 'panitia']),
            'rooms' => $selectedSchedule
                ? ExamRoom::orderBy('name')->when($pairs !== [], fn ($q) => $q->whereIn('id', array_column($pairs, 'room')))->get()
                : collect(),
            'sessions' => $selectedSchedule
                ? ExamSession::orderBy('name')->when($pairs !== [], fn ($q) => $q->whereIn('id', array_column($pairs, 'session')))->get()
                : collect(),
            'roomId' => $request->input('room_id'),
            'sessionId' => $request->input('session_id'),
        ]);
    }

    /**
     * Rekap Nilai Page.
     */
    public function nilai(Request $request): View
    {
        $schedules = ExamSchedule::latest()->get();
        $selectedScheduleId = $request->input('schedule_id', $schedules->first()?->id);
        $selectedSchedule = $selectedScheduleId ? ExamSchedule::find($selectedScheduleId) : null;

        $results = $selectedSchedule
            ? ExamResult::with('student')
                ->where('exam_schedule_id', $selectedSchedule->id)
                // schedule_id menentukan populasi; tanpa query string, tautan halaman 2
                // kehilangan jadwal terpilih dan controller jatuh ke jadwal terbaru.
                ->paginate(20)->withQueryString()
            : collect();

        // Kolom "PG / Objektif" dan "Esai" di rekap dipecah dari jawaban aslinya.
        // Denominatornya sama dengan SelesaiUjianAction (skor per butir ÷ total butir),
        // jadi kedua angka itu selalu menjumlah ke Nilai Akhir.
        $attemptIds = $results->pluck('exam_attempt_id')->filter()->unique()->all();

        if ($attemptIds !== []) {
            $perBentuk = ExamAnswer::whereIn('exam_answers.exam_attempt_id', $attemptIds)
                ->join('questions', 'questions.id', '=', 'exam_answers.question_id')
                ->selectRaw('exam_answers.exam_attempt_id, exam_answers.question_id, questions.question_type, SUM(COALESCE(exam_answers.score, 0)) as skor')
                ->groupBy('exam_answers.exam_attempt_id', 'exam_answers.question_id', 'questions.question_type')
                ->get();

            // Lingkup sama dengan agregasi nilai: hanya butir tugas attempt yang ikut
            // berjumlah, kalau tidak jumlah PG + Esai bisa melebihi Nilai Akhir ketika
            // ada baris jawaban di luar seed (sisa migrasi lama).
            $butirTugas = ExamAttempt::whereIn('id', $attemptIds)->get()
                ->mapWithKeys(fn (ExamAttempt $attempt) => [$attempt->id => $attempt->idButir()]);

            $perBentuk = $perBentuk->filter(function ($baris) use ($butirTugas) {
                return in_array((int) $baris->question_id, $butirTugas->get($baris->exam_attempt_id) ?? [], true);
            });

            $objektif = $perBentuk->whereNotIn('question_type', ['esai'])
                ->groupBy('exam_attempt_id')
                ->map(fn ($grup) => (float) $grup->sum('skor'));
            $esai = $perBentuk->whereIn('question_type', ['esai'])
                ->groupBy('exam_attempt_id')
                ->map(fn ($grup) => (float) $grup->sum('skor'));

            foreach ($results as $res) {
                $total = max(1, (int) $res->total_questions);
                $res->breakdown = [
                    'multiple_choice_score' => round(((float) ($objektif->get($res->exam_attempt_id) ?? 0) / $total) * 100, 1),
                    'essay_score' => round(((float) ($esai->get($res->exam_attempt_id) ?? 0) / $total) * 100, 1),
                ];
            }
        }

        return view('cbt.admin.nilai', compact('schedules', 'selectedSchedule', 'results'));
    }

    /**
     * Document Print Hub Page.
     */
    public function cetak(): View
    {
        $schedules = ExamSchedule::latest()->get();
        $classes = \App\Models\Classroom::orderBy('name')->get();
        $rooms = \App\Models\ExamRoom::orderBy('name')->get();
        $sessions = \App\Models\ExamSession::orderBy('name')->get();
        $app = \App\Models\AppSetting::instance();

        return view('cbt.admin.cetak', compact('schedules', 'classes', 'rooms', 'sessions', 'app'));
    }
}
