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
use App\Models\ExamProctorAllocation;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\NilaiBreakdownService;
use App\Services\ProctorScope;
use App\Services\RekapNilaiService;
use App\Services\RincianJawabanService;
use App\Support\StaffMenu;
use App\Support\StaffRole;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCbtController extends Controller
{
    /**
     * CBT Admin Dashboard.
     *
     * Satu rute, satu view — tetapi empat batas pandang. Seluruh angka dihitung
     * dari kueri yang sudah dibatasi peran, bukan dipotong di Blade:
     *   - admin/panitia : seluruh sekolah;
     *   - guru          : bank soal, jadwal, dan attempt miliknya (teacher_id);
     *   - pengawas      : hanya jadwal/ruang/sesi pada ProctorScope-nya.
     *
     * Pembatasan di kueri (bukan `@if` di view) penting supaya angka agregat
     * seperti "peserta sedang mengerjakan" tidak pernah menghitung data yang
     * tidak boleh dilihat peran tersebut.
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $peran = StaffRole::of($user);
        $guruSendiri = $peran === 'guru';
        $pengawas = $peran === 'pengawas';
        $teacherId = $guruSendiri ? (int) ($user?->teacher?->id ?? 0) : 0;
        $scope = $pengawas ? ProctorScope::resolve($user) : null;

        $bankQuery = QuestionBank::query();
        if ($guruSendiri) {
            $bankQuery->where('teacher_id', $teacherId);
        } elseif ($pengawas) {
            // Pengawas tidak memegang modul bank soal: jangan kirim angka sekolah.
            $bankQuery->whereRaw('1 = 0');
        }

        $scheduleQuery = ExamSchedule::query();
        if ($guruSendiri) {
            $scheduleQuery->whereHas('questionBank', fn ($qb) => $qb->where('teacher_id', $teacherId));
        } elseif ($pengawas && $scope) {
            $scheduleQuery->whereIn('id', $scope->scheduleIds());
        }

        $attemptQuery = ExamAttempt::query();
        if ($guruSendiri) {
            $attemptQuery->whereHas('examSchedule.questionBank', fn ($qb) => $qb->where('teacher_id', $teacherId));
        } elseif ($pengawas && $scope) {
            $scope->constrainAttemptsAcrossSchedules($attemptQuery, $scope->scheduleIds());
        }

        $totalBanks = (clone $bankQuery)->count();
        $totalQuestions = Question::whereIn('question_bank_id', (clone $bankQuery)->select('id'))->count();
        $totalSchedules = (clone $scheduleQuery)->count();
        $activeSchedules = (clone $scheduleQuery)->where('status', 'active')->count();
        $todayAttempts = (clone $attemptQuery)->whereDate('created_at', Carbon::today())->count();

        // Sesi yang sudah selesai & yang masih berjalan hari ini — dipisahkan dari
        // "total attempt hari ini" supaya angka di Beranda tidak ambigu: satu orang
        // yang mulai ujian yesterday lalu menyelesaikannya hari ini tetap dihitung
        // sebagai "mulai", bukan "selesai".
        $completedToday = (clone $attemptQuery)->where('status', 'completed')
            ->whereDate('created_at', Carbon::today())->count();
        $runningAttempts = (clone $attemptQuery)->where('status', 'in_progress')->count();

        // Data peserta & ruang sekolah hanya untuk peran yang mengelolanya; guru
        // dan pengawas tidak menerima angka ini sama sekali (null = kartu disembunyikan).
        $bisaKelolaData = $user?->hasRole(['admin', 'panitia']) ?? false;
        $totalStudents = $bisaKelolaData ? Student::count() : null;
        $totalRooms = $bisaKelolaData ? ExamRoom::count() : null;
        $totalRoomCapacity = $bisaKelolaData ? (int) ExamRoom::sum('capacity') : 0;

        // Ringkasan penugasan pengawas (bukan angka sekolah).
        $ruangTugas = $pengawas && $scope ? count($scope->roomIds()) : 0;
        $sesiTugas = $pengawas && $scope ? count($scope->sessionIds()) : 0;
        $jadwalTugas = $pengawas && $scope ? count($scope->scheduleIds()) : 0;

        // Jadwal aktif yang paling dekat — kartu hero menampilkan sisa waktunya.
        $nextSchedule = (clone $scheduleQuery)
            ->where('status', 'active')
            ->where('end_time', '>=', Carbon::now())
            ->orderBy('start_time')
            ->first(['id', 'title', 'token', 'start_time', 'end_time']);

        $recentSchedules = (clone $scheduleQuery)->with('questionBank')
            ->withCount('attempts')
            ->latest()
            ->limit(5)
            ->get();

        // withCount('attempts') di atas menghitung lintas ruang. Untuk pengawas
        // angka itu harus mengikuti pasangan ruang+sesi penugasannya — sama
        // seperti Zona Pengawasan — bukan total partisipasi sekolah.
        if ($pengawas && $scope && $recentSchedules->isNotEmpty()) {
            $jadwalIds = $recentSchedules->pluck('id')->all();
            $counts = $scope->constrainAttemptsAcrossSchedules(
                ExamAttempt::query()->whereIn('exam_schedule_id', $jadwalIds),
                $jadwalIds
            )->selectRaw('exam_schedule_id, COUNT(*) as aggregate')
                ->groupBy('exam_schedule_id')
                ->pluck('aggregate', 'exam_schedule_id');

            $recentSchedules->each(
                fn (ExamSchedule $jadwal) => $jadwal->setAttribute('attempts_count', (int) ($counts[$jadwal->id] ?? 0))
            );
        }

        // ── Kesiapan hari-H (khusus panitia) ────────────────────────────────
        // Menjawab satu pertanyaan: jadwal terdekat sudah bisa dijalankan atau
        // belum. Empat syarat minimum diperiksa per jadwal — bank soal berisi
        // butir, ruang+sesi sudah dibagi, pengawas tertugaskan, dan token ada
        // bila diwajibkan. Panel ini sengaja tidak dirender untuk peran lain:
        // admin punya menu penuh, guru/pengawas bukan pemilik kesiapan ujian.
        $kesiapan = collect();
        $kesiapanSiap = 0;
        $kesiapanPerlu = 0;

        if ($peran === 'panitia') {
            $kesiapan = (clone $scheduleQuery)
                ->whereIn('status', ['active', 'draft'])
                ->where('end_time', '>=', Carbon::now())
                ->with(['questionBank' => fn ($q) => $q->withCount('questions')])
                ->withCount([
                    'proctorAllocations',
                    'proctorAllocations as pengawas_count' => fn ($q) => $q->whereNotNull('teacher_id'),
                ])
                ->orderBy('start_time')
                ->limit(6)
                ->get()
                ->map(function (ExamSchedule $jadwal) {
                    $bankSoal = (int) ($jadwal->questionBank?->questions_count ?? 0);
                    $pembagian = (int) $jadwal->proctor_allocations_count > 0;
                    $pengawas = (int) $jadwal->pengawas_count > 0;
                    $token = ! $jadwal->require_token || filled($jadwal->token);

                    $jadwal->setAttribute('cek_soal', $bankSoal);
                    $jadwal->setAttribute('cek_pembagian', $pembagian);
                    $jadwal->setAttribute('cek_pengawas', $pengawas);
                    $jadwal->setAttribute('cek_token', $token);
                    $jadwal->setAttribute('siap', $bankSoal > 0 && $pembagian && $pengawas && $token);

                    return $jadwal;
                });

            $kesiapanSiap = $kesiapan->where('siap', true)->count();
            $kesiapanPerlu = $kesiapan->count() - $kesiapanSiap;
        }

        // ── Zona pengawasan (khusus pengawas) ──────────────────────────────
        // Ringkasan per jadwal yang benar-benar ditugaskan. Semua angka dihitung
        // lewat ProctorScope, sehingga ruang/sesi di luar penugasan tidak ikut.
        $pengawasan = collect();
        $pengawasanTerdaftar = 0;
        $pengawasanBerjalan = 0;
        $konsolRuang = collect();
        $perhatian = collect();

        if ($pengawas && $scope) {
            $jadwalZona = (clone $scheduleQuery)
                ->where('end_time', '>=', Carbon::now())
                ->orderBy('start_time')
                ->limit(6)
                ->get(['id', 'title', 'start_time', 'end_time', 'status']);

            // Tiga kueri agregat untuk semua jadwal (bukan tiga per jadwal) —
            // lihat ProctorScope::zoneSummary.
            $ringkasan = $scope->zoneSummary($jadwalZona->pluck('id')->all());

            $pengawasan = $jadwalZona->map(function (ExamSchedule $jadwal) use ($scope, $ringkasan) {
                $pasangan = $scope->pairsForSchedule($jadwal->id);
                $angka = $ringkasan[$jadwal->id] ?? ['terdaftar' => 0, 'berjalan' => 0, 'belum' => 0];

                return [
                    'judul' => $jadwal->title,
                    'mulai' => $jadwal->start_time?->format('d M H:i') ?? '-',
                    'ruang' => count($pasangan),
                    'terdaftar' => $angka['terdaftar'],
                    'berjalan' => $angka['berjalan'],
                    'belum' => $angka['belum'],
                    'url' => route('cbt.status.index', ['schedule_id' => $jadwal->id]),
                ];
            });

            $pengawasanTerdaftar = (int) $pengawasan->sum('terdaftar');
            $pengawasanBerjalan = (int) $pengawasan->sum('berjalan');

            // Konsol Ruang (§7.5): satu baris per pasangan ruang+sesi dari
            // roomSummary — tiga kueri agregat lagi, tetap tanpa N+1.
            $ringkasanRuang = $scope->roomSummary($jadwalZona->pluck('id')->all());

            $pasanganIds = collect($jadwalZona->flatMap(fn ($j) => $scope->pairsForSchedule($j->id)));
            $namaRuang = ExamRoom::whereIn('id', $pasanganIds->pluck('room')->unique())->pluck('name', 'id');
            $sesiRows = ExamSession::whereIn('id', $pasanganIds->pluck('session')->unique())->get()->keyBy('id');

            // Dibangun langsung dari model agar tidak bergantung pada pencocokan string.
            $konsolRuang = collect();
            foreach ($jadwalZona as $jadwal) {
                foreach (($ringkasanRuang[$jadwal->id] ?? []) as $r) {
                    $sesi = $sesiRows->get($r['session']);
                    $konsolRuang->push([
                        'jadwal' => $jadwal->title,
                        'ruang' => $namaRuang[$r['room']] ?? '#'.$r['room'],
                        'sesi' => $sesi?->name ?? '#'.$r['session'],
                        'sesi_jam' => $sesi ? trim(($sesi->start_time ?? '').'–'.($sesi->end_time ?? ''), '–') : '',
                        'terdaftar' => $r['terdaftar'],
                        'berjalan' => $r['berjalan'],
                        'belum' => $r['belum'],
                    ]);
                }
            }
            $konsolRuang = $konsolRuang->take(10)->values();

            // Peserta perlu perhatian: pelanggaran tercatat atau attempt diblokir.
            $perhatian = $scope->attentionAttempts($jadwalZona->pluck('id')->all(), 5);
        }

        // ── Komposisi §7: zona prioritas per peran ─────────────────────────
        // Tugas Saya (guru): empat antrean kerja yang bisa langsung ditindaklanjuti.
        // Angka "nilai belum lengkap" memakai perhitungan badge menu yang sama
        // (StaffMenu::nilaiBadge) supaya dashboard dan sidebar tidak pernah
        // menampilkan dua angka berbeda untuk pekerjaan yang sama.
        $tugasGuru = collect();
        $statusKartuGuru = collect();
        $performaKelas = collect();
        if ($guruSendiri) {
            $tugasGuru = collect([
                // created_by menyimpan USER id (bukan teacher id) — scope yang
                // sama dengan KartuSoalController::index untuk guru.
                ['label' => 'Kartu soal perlu revisi', 'jumlah' => Kartusoal::where('status', 'revision')->where('created_by', $user->id)->count(), 'url' => route('cbt.kartu_soal.index'), 'ikon' => 'ri-stack-line'],
                ['label' => 'Bank soal belum berisi butir', 'jumlah' => QuestionBank::where('teacher_id', $teacherId)->whereDoesntHave('questions')->count(), 'url' => route('cbt.admin.bank_soal'), 'ikon' => 'ri-folder-open-line'],
                ['label' => 'Nilai akhir belum lengkap', 'jumlah' => (int) (StaffMenu::nilaiBadge($user)['text'] ?? 0), 'url' => route('cbt.guru.nilai.index'), 'ikon' => 'ri-calculator-line'],
                ['label' => 'Ujian selesai belum dinilai', 'jumlah' => ExamAttempt::where('status', 'completed')->whereDoesntHave('result')->whereHas('examSchedule.questionBank', fn ($qb) => $qb->where('teacher_id', $teacherId))->count(), 'url' => route('cbt.admin.nilai'), 'ikon' => 'ri-file-text-line'],
            ]);

            // Status kartu soal guru (§7.3): donut status dari kartu miliknya.
            // Empat status yang dipakai alur review; total 0 → panel tidak render.
            $statusKartuGuru = Kartusoal::where('created_by', $user->id)
                ->selectRaw('status, COUNT(*) AS c')
                ->groupBy('status')
                ->pluck('c', 'status');

            // Performa kelas (§7.3): definisi "lulus" = exam_results.is_passed,
            // yang sudah dihitung terhadap KKM efektif jadwal oleh
            // ScoringRecalculator — dashboard tidak menghitung ulang ambang.
            // Dikelompokkan per mapel (subject bank, fallback nama bank) × kelas.
            $performaKelas = \App\Models\ExamResult::query()
                ->join('exam_schedules as es', 'es.id', '=', 'exam_results.exam_schedule_id')
                ->join('question_banks as qb', 'qb.id', '=', 'es.question_bank_id')
                ->leftJoin('subjects as sub', 'sub.id', '=', 'qb.subject_id')
                ->join('students as st', 'st.id', '=', 'exam_results.student_id')
                ->join('classrooms as cl', 'cl.id', '=', 'st.classroom_id')
                ->where('qb.teacher_id', $teacherId)
                ->whereNull('st.deleted_at')
                ->selectRaw("COALESCE(sub.name, qb.name) AS mapel, cl.name AS kelas,
                    COUNT(*) AS total,
                    SUM(CASE WHEN exam_results.is_passed THEN 1 ELSE 0 END) AS lulus,
                    AVG(exam_results.final_score) AS rata")
                ->groupBy('mapel', 'kelas')
                ->orderByDesc('total')
                ->limit(6)
                ->get();
        }

        // Kesiapan hari ini (panitia): strip metrik yang bisa dihitung jujur —
        // jadwal yang berlangsung hari ini, ruang & pengawas yang ditugaskan
        // padanya, dan siswa yang belum punya alokasi ruang/sesi sama sekali.
        $kesiapanHariIni = null;
        $timelineSesi = collect();
        $okupansiRuang = collect();
        $verifikasiLaporan = collect();
        if ($peran === 'panitia') {
            $jadwalHariIniIds = (clone $scheduleQuery)
                ->where('status', 'active')
                ->where('start_time', '<=', Carbon::today()->endOfDay())
                ->where('end_time', '>=', Carbon::today()->startOfDay())
                ->pluck('id');

            $kesiapanHariIni = [
                'jadwal' => $jadwalHariIniIds->count(),
                'ruang' => ExamProctorAllocation::whereIn('exam_schedule_id', $jadwalHariIniIds)->distinct()->count('exam_room_id'),
                'pengawas' => ExamProctorAllocation::whereIn('exam_schedule_id', $jadwalHariIniIds)->whereNotNull('teacher_id')->count(),
                'belum_alokasi' => Student::whereDoesntHave('studentExamAllocations')->count(),
            ];

            // Timeline sesi & okupansi ruang (§7.4): alokasi panitia bersifat
            // per jadwal+ruang+sesi, jadi timeline diturunkan dari
            // exam_proctor_allocations — satu query eager-load untuk semua
            // jadwal hari ini.
            $jadwalHariIni = (clone $scheduleQuery)
                ->where('status', 'active')
                ->where('start_time', '<=', Carbon::today()->endOfDay())
                ->where('end_time', '>=', Carbon::today()->startOfDay())
                ->orderBy('start_time')
                ->get(['id', 'title', 'start_time', 'end_time']);

            $alokasiHariIni = ExamProctorAllocation::whereIn('exam_schedule_id', $jadwalHariIniIds)
                ->with(['examSession:id,name,start_time,end_time', 'examRoom:id,name,capacity'])
                ->get();

            $timelineSesi = $jadwalHariIni->map(function ($jadwal) use ($alokasiHariIni) {
                $pasangan = $alokasiHariIni->where('exam_schedule_id', $jadwal->id);

                return [
                    'judul' => $jadwal->title,
                    'jam' => trim(($jadwal->start_time?->format('H:i') ?? '').'–'.($jadwal->end_time?->format('H:i') ?? ''), '–'),
                    'sesi' => $pasangan->pluck('examSession.name')->filter()->unique()->values(),
                    'ruang' => $pasangan->pluck('examRoom.name')->filter()->unique()->values(),
                ];
            })->values();

            // Okupansi: kursi terisi = siswa berbeda yang dialokasikan ke ruang
            // itu (alokasi siswa tidak per-jadwal, jadi angka ini cakupan ruang
            // pada hari ini, bukan per sesi).
            $ruangIds = $alokasiHariIni->pluck('exam_room_id')->unique()->values();
            $kursiTerisi = $ruangIds->isEmpty()
                ? collect()
                : StudentExamAllocation::whereIn('exam_room_id', $ruangIds)
                    ->selectRaw('exam_room_id, COUNT(DISTINCT student_id) AS c')
                    ->groupBy('exam_room_id')
                    ->pluck('c', 'exam_room_id');

            $okupansiRuang = $alokasiHariIni->pluck('examRoom')->filter()->unique('id')
                ->map(fn ($r) => [
                    'nama' => $r->name,
                    'kapasitas' => (int) $r->capacity,
                    'terisi' => (int) ($kursiTerisi[$r->id] ?? 0),
                ])
                ->sortByDesc('terisi')
                ->values();

            // Verifikasi laporan (§7.4): definisi "laporan siap" = jadwal yang
            // sudah berakhir dan SEMUA attempt-nya completed — attempt
            // in_progress/blocked berarti laporan nilai belum final.
            $verifikasiLaporan = (clone $scheduleQuery)
                ->where('end_time', '<', now())
                ->withCount([
                    'attempts',
                    'attempts as attempts_belum_selesai' => fn ($q) => $q->where('status', '!=', 'completed'),
                ])
                ->orderByDesc('end_time')
                ->limit(5)
                ->get(['id', 'title', 'end_time'])
                ->map(fn ($j) => [
                    'judul' => $j->title,
                    'selesai' => $j->end_time?->format('d M H:i'),
                    'total' => (int) $j->attempts_count,
                    'belum' => (int) $j->attempts_belum_selesai,
                    'siap' => (int) $j->attempts_belum_selesai === 0,
                ]);
        }

        // Alert bar anomali (admin): hanya dirender bila ada hal yang menuntut
        // tindakan — kartu soal menunggu review dan bank soal kosong.
        $alertAdmin = collect();
        $antreanReview = collect();
        if ($peran === 'admin') {
            $menungguReview = Kartusoal::where('status', 'submitted')->count();
            $bankKosong = QuestionBank::whereDoesntHave('questions')->count();

            if ($menungguReview > 0) {
                $alertAdmin->push(['teks' => $menungguReview.' kartu soal menunggu review', 'url' => route('cbt.kartu_soal.index'), 'ikon' => 'ri-stack-line']);
            }
            if ($bankKosong > 0) {
                $alertAdmin->push(['teks' => $bankKosong.' bank soal belum berisi butir', 'url' => route('cbt.admin.bank_soal'), 'ikon' => 'ri-folder-open-line']);
            }

            // Umur backup (§7.2): backup adalah sinyal operasional — tidak ada
            // backup sama sekali atau yang terakhir >24 jam lalu perlu perhatian.
            $backupTerakhir = (app(\App\Services\DatabaseBackupService::class)->getBackupsList())[0] ?? null;
            if ($backupTerakhir === null) {
                $alertAdmin->push(['teks' => 'Belum ada backup database sama sekali', 'url' => route('cbt.admin.backup.index'), 'ikon' => 'ri-database-2-line']);
            } elseif (Carbon::createFromTimestamp($backupTerakhir['created_timestamp'])->lt(now()->subDay())) {
                $alertAdmin->push(['teks' => 'Backup terakhir '.$backupTerakhir['diff_for_humans'], 'url' => route('cbt.admin.backup.index'), 'ikon' => 'ri-database-2-line']);
            }

            // Sesi bermasalah: jadwal aktif yang sudah berjalan >15 menit
            // tanpa satu pun attempt in_progress — sinyal paling awal sebelum
            // panitia menyadari sesi kosong (ambang 15 menit disepakati).
            $jadwalBermasalah = (clone $scheduleQuery)
                ->where('status', 'active')
                ->where('start_time', '<=', now()->subMinutes(15))
                ->where('end_time', '>=', now())
                ->whereDoesntHave('attempts', fn ($a) => $a->where('status', 'in_progress'))
                ->limit(3)
                ->get(['id', 'title']);

            if ($jadwalBermasalah->isNotEmpty()) {
                $alertAdmin->push([
                    'teks' => $jadwalBermasalah->count().' sesi berjalan >15 menit tanpa peserta'.($jadwalBermasalah->count() > 1 ? '' : ': '.$jadwalBermasalah->first()->title),
                    'url' => route('cbt.status.index'),
                    'ikon' => 'ri-error-warning-line',
                ]);
            }

            $antreanReview = Kartusoal::where('status', 'submitted')
                ->with('creator')
                ->latest()
                ->limit(5)
                ->get();
        }

        // Log aktivitas terkini (audit trail) — dipakai panel "Log Aktivitas" di Beranda.
        // Jejak login peserta bersifat lintas sekolah, jadi hanya peran yang juga
        // boleh membuka halaman Log Aktivitas (cbt.role: admin, guru, panitia) yang
        // melihatnya. Pengawas tetap boleh masuk Beranda, tapi tanpa log global.
        // Guru hanya menerima jejak dari ujian yang bank soalnya miliknya.
        $bolehLihatLog = $user?->hasRole(['admin', 'guru', 'panitia']) ?? false;

        $logQuery = ExamActivityLog::query();
        if ($guruSendiri) {
            $logQuery->whereHas(
                'examAttempt.examSchedule.questionBank',
                fn ($qb) => $qb->where('teacher_id', $teacherId)
            );
        }

        $recentLogs = $bolehLihatLog
            ? $logQuery->with(['student.classroom', 'examAttempt.examSchedule'])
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

        // Sapaan penyambu di hero Beranda: mengikuti jam server (config app.timezone),
        // bukan jam dinding perangkat — kalimat "selamat malam" saatserver masih
        // siang membuat Beranda terasa salah.
        $jam = Carbon::now()->hour;
        $sapaan = match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('cbt.admin.dashboard', compact(
            'peran',
            'bisaKelolaData',
            'totalBanks',
            'totalQuestions',
            'totalSchedules',
            'activeSchedules',
            'todayAttempts',
            'completedToday',
            'runningAttempts',
            'totalStudents',
            'totalRooms',
            'totalRoomCapacity',
            'ruangTugas',
            'sesiTugas',
            'jadwalTugas',
            'kesiapan',
            'kesiapanSiap',
            'kesiapanPerlu',
            'pengawasan',
            'pengawasanTerdaftar',
            'pengawasanBerjalan',
            'konsolRuang',
            'perhatian',
            'tugasGuru',
            'statusKartuGuru',
            'performaKelas',
            'kesiapanHariIni',
            'timelineSesi',
            'okupansiRuang',
            'verifikasiLaporan',
            'alertAdmin',
            'antreanReview',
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
        if ($request->filled('kategori')) {
            $kat = strtolower(trim((string) $request->input('kategori')));
            if ($kat === 'reguler') {
                $query->reguler();
            } elseif (in_array($kat, ['survei_karakter', 'sulingjar'], true)) {
                $query->where('kategori_bank', $kat);
            }
        }
        if ($request->filled('jenis')) {
            $query->where('exam_type_id', $request->integer('jenis'));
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

        // Guru hanya memfilter mapel yang diampukan; admin/panitia melihat semua.
        $user = $request->user();
        if ($user?->hasRole('guru') && ! $user->hasRole(['admin', 'panitia'])) {
            $subjects = $subjects->whereIn('id', $user->teacher?->mapelDiampuIds() ?? [])->values();
        }
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $levels = Classroom::select('level')->distinct()->orderBy('level')->pluck('level')->filter()->values()->all();
        if (empty($levels)) {
            $levels = ['10', '11', '12'];
        }

        $examTypes = ExamType::ordered(true);
        $kartuSoals = Kartusoal::orderBy('judul')->get();
        $setting = AppSetting::instance();

        $subtesOptions = QuestionBank::subtesOptions();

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
                'sections.questionBank',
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

        $levels = ['10', '11', '12'];
        $mapels = Subject::orderBy('name')->get();
        $gurus = Teacher::orderBy('name')->get();
        $examTypes = ExamType::ordered(false);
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
        $schedule?->loadMissing(['questionBank', 'sections.questionBank']);
        $tpActive = AcademicYear::where('is_active', true)->first();
        $smtActive = AcademicSemester::where('is_active', true)->first();

        // Bank yang sudah punya jadwal ditandai di pemilih bank soal. Saat mengubah
        // jadwal, jadwal yang sedang diedit tidak ikut dihitung supaya banknya sendiri
        // tidak tampak "sudah dijadwalkan".
        $banks = QuestionBank::dapatDilihat($request->user())
            ->reguler()
            ->withCount(['examSchedules as scheduled_count' => function ($query) use ($schedule) {
                if ($schedule) {
                    $query->whereKeyNot($schedule->getKey());
                }
            }])
            ->orderBy('code')
            ->get();

        $surveyBanks = QuestionBank::dapatDilihat($request->user())
            ->survei()
            ->withCount('questions')
            ->orderBy('kategori_bank')
            ->orderBy('code')
            ->get();

        return view('cbt.admin.jadwal_form', [
            'schedule'          => $schedule,
            'subjects'          => Subject::orderBy('name')->get(),
            'banks'             => $banks,
            'surveyBanks'       => $surveyBanks,
            'examTypes'         => ExamType::ordered(false),
            'academicYears'     => AcademicYear::orderByDesc('year')->get(),
            'academicSemesters' => AcademicSemester::orderBy('semester')->get(),
            'tp_active'         => $tpActive,
            'smt_active'        => $smtActive,
            'rentangSesi'       => ExamSession::rentangWaktu(),
        ]);
    }

    /**
     * Live Proctor Monitor Page.
     */
    public function pengawas(Request $request): RedirectResponse
    {
        return redirect()->route('cbt.status.index', $request->only(['schedule_id', 'room_id', 'session_id']));
    }

    /**
     * Rekap Nilai Page.
     *
     * Satu halaman untuk seluruh pekerjaan nilai hasil ujian: daftar hasil per
     * jadwal (dengan filter nama/kelas), rekap per mapel × kelas, koreksi manual
     * isian singkat & esai, katrol nilai, dan unduhan Excel.
     *
     * Lingkup daftar jadwal sama dengan Beranda: guru hanya bank miliknya,
     * pengawas hanya jadwal penugasannya. Pengawas tetap boleh membuka halaman
     * (layar baca), tetapi tombol tulis disembunyikan — endpoint tulisnya di
     * bawah cbt.role admin,guru,panitia memang menolak pengawas.
     */
    public function nilai(Request $request): View
    {
        $user = $request->user();

        $filter = [
            'q' => trim((string) $request->input('q', '')),
            'kelas' => (string) $request->input('kelas', ''),
            'mapel' => (string) $request->input('mapel', ''),
        ];

        $schedules = $this->jadwalDalamLingkup($user)
            ->when($filter['mapel'] !== '', fn ($q) => $q->whereHas(
                'questionBank',
                fn ($qb) => $qb->where('subject_id', (int) $filter['mapel'])
            ))
            ->latest('start_time')
            ->get();

        $requestedScheduleId = (int) $request->input('schedule_id', 0);
        $selectedSchedule = $requestedScheduleId > 0
            ? ($schedules->firstWhere('id', $requestedScheduleId) ?? $schedules->first())
            : $schedules->first();

        $resultsQuery = ExamResult::with(['student.classroom']);

        if ($selectedSchedule) {
            $resultsQuery->where('exam_schedule_id', $selectedSchedule->id);
        } else {
            $resultsQuery->whereRaw('1 = 0');
        }

        if ($filter['q'] !== '') {
            $resultsQuery->whereHas('student', function ($q) use ($filter) {
                $q->where('name', 'like', '%'.$filter['q'].'%')
                    ->orWhere('nis', 'like', '%'.$filter['q'].'%');
            });
        }

        if ($filter['kelas'] !== '') {
            $resultsQuery->whereHas('student', fn ($q) => $q->where('classroom_id', (int) $filter['kelas']));
        }

        // Statistik ringkasan dihitung dari seluruh populasi terfilter (bukan halaman aktif saja).
        $statRow = $selectedSchedule
            ? (clone $resultsQuery)->selectRaw('COUNT(*) as total, AVG(final_score) as avg_score, MAX(final_score) as max_score, MIN(final_score) as min_score')->first()
            : null;
        $statistik = [
            'total' => (int) ($statRow->total ?? 0),
            'avg' => $statRow && $statRow->total > 0 ? round((float) $statRow->avg_score, 1) : 0,
            'max' => $statRow && $statRow->total > 0 ? round((float) $statRow->max_score, 1) : 0,
            'min' => $statRow && $statRow->total > 0 ? round((float) $statRow->min_score, 1) : 0,
        ];

        $results = $resultsQuery
            ->orderBy('student_id')
            // schedule_id/filter menentukan populasi; tanpa query string, tautan
            // halaman 2 kehilangan jadwal terpilih dan jatuh ke jadwal terbaru.
            ->paginate(20)->withQueryString();

        // Kolom bentuk soal (PG, esai, isian) dipecah dari jawaban aslinya lewat
        // satu layanan yang denominatornya sama dengan agregasi nilai.
        $rincian = app(NilaiBreakdownService::class)->perAttempt($results->items());

        // Hitung jumlah butir yang masih perlu dikoreksi manual per attempt pada halaman ini.
        $attemptIdsPage = collect($results->items())->pluck('exam_attempt_id')->filter()->values()->all();
        $pendingByAttempt = $attemptIdsPage === [] ? [] : ExamAnswer::query()
            ->whereIn('exam_attempt_id', $attemptIdsPage)
            ->where('manually_graded', false)
            ->where(function ($q) {
                $q->whereHas('question', fn ($sub) => $sub->where('question_type', 'esai'))
                    ->orWhere(function ($sub) {
                        $sub->where('is_correct', false)
                            ->whereHas('question', fn ($qq) => $qq->where('question_type', 'isian'));
                    });
            })
            ->selectRaw('exam_attempt_id, COUNT(*) as cnt')
            ->groupBy('exam_attempt_id')
            ->pluck('cnt', 'exam_attempt_id')
            ->all();

        foreach ($results as $res) {
            $res->breakdown = $rincian[(int) $res->exam_attempt_id] ?? [
                'multiple_choice_score' => 0.0,
                'essay_score' => 0.0,
                'short_answer_score' => 0.0,
            ];
            $res->pending_manual_count = (int) ($pendingByAttempt[(int) $res->exam_attempt_id] ?? 0);
        }

        // Antrean koreksi manual seluruh jadwal (bukan hanya halaman ini): esai yang
        // belum dinilai, ditambah isian singkat yang tidak cocok kunci dan belum
        // dikoreksi. Isian yang sudah benar otomatis tidak perlu menyita perhatian.
        $jumlahPerluKoreksi = $selectedSchedule === null ? 0 : ExamAnswer::query()
            ->whereHas('examAttempt', fn ($q) => $q
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->where('status', 'completed'))
            ->where('manually_graded', false)
            ->where(function ($q) {
                $q->whereHas('question', fn ($sub) => $sub->where('question_type', 'esai'))
                    ->orWhere(function ($sub) {
                        $sub->where('is_correct', false)
                            ->whereHas('question', fn ($qq) => $qq->where('question_type', 'isian'));
                    });
            })
            ->count();

        // Rekap per mapel × kelas lintas jadwal (difilter mapel/kelas, bukan jadwal).
        $rekap = app(RekapNilaiService::class)->baris($user, [
            'mapel' => $filter['mapel'],
            'kelas' => $filter['kelas'],
        ]);

        $kelasOpsi = Classroom::query()->orderBy('name')->get(['id', 'name']);
        $mapelOpsi = Subject::query()->orderBy('name')->get(['id', 'name']);
        $bolehKelola = (bool) $user?->hasRole(['admin', 'guru', 'panitia']);

        return view('cbt.admin.nilai', compact(
            'schedules',
            'selectedSchedule',
            'results',
            'statistik',
            'filter',
            'rekap',
            'jumlahPerluKoreksi',
            'kelasOpsi',
            'mapelOpsi',
            'bolehKelola'
        ));
    }

    /**
     * Halaman koreksi jawaban satu peserta: isian singkat, esai/uraian, serta
     * tinjauan menjodohkan dan benar/salah.
     *
     * Alamatnya sendiri, bukan modal di atas tabel nilai: koreksi jadi bisa
     * dimuat ulang, ditandai, dan dibuka dari rekap mana pun tanpa kehilangan
     * halaman/filter tempat guru menemukan peserta. Endpoint tulisnya tetap
     * `cbt.grades.koreksi_jawaban`; pemeriksaan peran di sana yang menolak
     * pengawas, jadi halaman ini hanya menyembunyikan tombolnya.
     */
    public function nilaiKoreksi(Request $request, int $id, int $attemptId): View
    {
        $user = $request->user();
        $schedule = $this->jadwalDalamLingkup($user)->find($id);

        abort_if($schedule === null, 404, 'Jadwal ujian tidak ada dalam lingkup Anda.');

        // Attempt harus milik jadwal ini, bukan attempt lain dari jadwal lain yang
        // bisa saja terbaca lewat id.
        $attempt = ExamAttempt::with(['student.classroom', 'examSchedule.questionBank.subject'])
            ->where('exam_schedule_id', $schedule->id)
            ->findOrFail($attemptId);

        $result = ExamResult::where('exam_attempt_id', $attempt->id)->first();
        $rincian = app(RincianJawabanService::class)->untukAttempt($attempt);

        $orderedAttemptIds = ExamResult::query()
            ->where('exam_schedule_id', $schedule->id)
            ->orderBy('student_id')
            ->pluck('exam_attempt_id')
            ->values()
            ->all();
        $pos = array_search($attempt->id, $orderedAttemptIds, true);
        $prevAttemptId = $pos !== false && $pos > 0 ? $orderedAttemptIds[$pos - 1] : null;
        $nextAttemptId = $pos !== false && $pos < count($orderedAttemptIds) - 1 ? $orderedAttemptIds[$pos + 1] : null;

        return view('cbt.admin.nilai_koreksi', [
            'schedule' => $schedule,
            'attempt' => $attempt,
            'result' => $result,
            'rincian' => $rincian,
            'prevAttemptId' => $prevAttemptId,
            'nextAttemptId' => $nextAttemptId,
            'urutanPeserta' => $pos !== false ? $pos + 1 : null,
            'totalPeserta' => count($orderedAttemptIds),
            'bolehKelola' => (bool) $user?->hasRole(['admin', 'guru', 'panitia']),
        ]);
    }

    /**
     * Kueri jadwal dalam lingkup peran: guru hanya bank miliknya, pengawas hanya
     * jadwal penugasannya, admin/panitia seluruh sekolah. Dipakai rekap nilai dan
     * halaman koreksi supaya keduanya membaca jadwal yang sama.
     */
    private function jadwalDalamLingkup(?User $user): \Illuminate\Database\Eloquent\Builder
    {
        $peran = StaffRole::of($user);
        $query = ExamSchedule::query()->with('questionBank.subject');

        if ($peran === 'guru') {
            $teacherId = (int) ($user?->teacher?->id ?? 0);
            $query->whereHas('questionBank', fn ($qb) => $qb->where('teacher_id', $teacherId));
        } elseif ($peran === 'pengawas') {
            $ids = ProctorScope::resolve($user)?->scheduleIds() ?? [];
            $ids === [] ? $query->whereRaw('1 = 0') : $query->whereIn('id', $ids);
        }

        return $query;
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
