<?php

namespace App\Http\Controllers;

use App\Actions\Proctor\PaksaSelesaiPesertaAction;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamProctorAction;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Services\LiveExamStatsService;
use App\Services\ProctorScope;
use App\Support\Agama;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CbtStatusController extends Controller
{
    /**
     * Tampilan utama monitoring ujian real-time (terintegrasi dengan Ruang Pengawas).
     */
    public function index(Request $request): View
    {
        $scope = ProctorScope::resolve($request->user());

        $schedules = ExamSchedule::with('questionBank.subject')
            ->whereIn('status', ['active', 'draft'])
            ->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0]))
            ->latest()
            ->get();

        $scheduleInput = $request->input('schedule_id');
        // Default ke 'all' (gabungan jadwal/mapel dalam 1 ruang) jika schedule_id tidak dipilih eksplisit
        $isAllSchedules = ($scheduleInput === null || $scheduleInput === '' || $scheduleInput === 'all');

        $selectedSchedule = null;
        if (! $isAllSchedules) {
            abort_unless(
                $schedules->contains('id', (int) $scheduleInput),
                403,
                'Jadwal tersebut tidak menjadi penugasan Anda.'
            );
            $selectedSchedule = ExamSchedule::with('questionBank.subject')->find((int) $scheduleInput);
        }

        if ($selectedSchedule) {
            $pairs = $scope->pairsForSchedule($selectedSchedule->id);
            $allowedRoomIds = array_values(array_unique(array_column($pairs, 'room')));
            $allowedSessionIds = array_values(array_unique(array_column($pairs, 'session')));
        } else {
            $allowedRoomIds = $scope->unrestricted ? [] : $scope->roomIds();
            $allowedSessionIds = $scope->unrestricted ? [] : $scope->sessionIds();
        }

        $hasSchedules = $schedules->isNotEmpty();

        return view('cbt.admin.status.index', [
            'schedules' => $schedules,
            'selectedSchedule' => $selectedSchedule,
            'isAllSchedules' => $isAllSchedules && $hasSchedules,
            'hasSchedules' => $hasSchedules,
            'scopeLimited' => ! $scope->unrestricted,
            'canManageTimer' => $request->user()?->hasRole(['admin', 'panitia']) ?? false,
            'rooms' => $hasSchedules
                ? ExamRoom::orderBy('name')->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $allowedRoomIds ?: [0]))->get()
                : collect(),
            'sessions' => $hasSchedules
                ? ExamSession::orderBy('name')->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $allowedSessionIds ?: [0]))->get()
                : collect(),
            'roomId' => $request->input('room_id'),
            'sessionId' => $request->input('session_id'),
        ]);
    }

    /**
     * Format kaskade tanggal pelaksanaan, ruang, sesi, dan kelas (Port CI4 Cbtstatus::getTglJadwalUjian).
     */
    public function getTglJadwalUjian(Request $request): JsonResponse
    {
        $scope = ProctorScope::resolve($request->user());

        $jadwals = ExamSchedule::with(['questionBank.subject'])
            ->whereIn('status', ['active', 'draft'])
            ->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0]))
            ->orderBy('start_time', 'asc')
            ->get();

        $tglJadwal = [];
        $ruangs = [];
        $sesis = [];
        $kelases = [];
        $allJadwal = [];

        $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $masterRuangs = ExamRoom::all();
        $masterSesis = ExamSession::all();

        foreach ($jadwals as $jad) {
            $carbonDate = $jad->start_time ?? now();
            $d = $carbonDate->format('Y-m-d');

            if (! isset($tglJadwal[$d])) {
                $dayName = $hariIndo[$carbonDate->dayOfWeek] ?? '';
                $monthName = $bulanIndo[$carbonDate->month] ?? '';
                $tglJadwal[$d] = $dayName.', '.$carbonDate->day.' '.$monthName.' '.$carbonDate->year;
            }

            // Kumpulkan kelas scope
            $arrKls = (array) ($jad->questionBank?->classrooms_scope ?? []);
            if (! isset($kelases[$d])) {
                $kelases[$d] = [];
            }
            if (! empty($arrKls)) {
                $kelasModels = Classroom::whereIn('id', $arrKls)->get();
                foreach ($kelasModels as $km) {
                    $kelases[$d][$km->id] = $km->name;
                }
            }

            // All jadwal per date
            if (! isset($allJadwal[$d])) {
                $allJadwal[$d] = [];
            }
            $allJadwal[$d][$jad->id] = $jad->questionBank?->code ?? $jad->title;

            // Ruang & Sesi per date
            if (! isset($ruangs[$d])) {
                $ruangs[$d] = [];
            }
            if (! isset($sesis[$d])) {
                $sesis[$d] = [];
            }

            foreach ($masterRuangs as $mr) {
                $ruangs[$d][$mr->id] = $mr->name;
            }
            foreach ($masterSesis as $ms) {
                $sesis[$d][$ms->id] = $ms->name;
            }
        }

        // Fallback jika tidak ada jadwal hari ini
        if (empty($tglJadwal)) {
            $today = now()->format('Y-m-d');
            $carbonToday = now();
            $dayName = $hariIndo[$carbonToday->dayOfWeek] ?? '';
            $monthName = $bulanIndo[$carbonToday->month] ?? '';
            $tglJadwal[$today] = $dayName.', '.$carbonToday->day.' '.$monthName.' '.$carbonToday->year;

            $ruangs[$today] = $masterRuangs->pluck('name', 'id')->all();
            $sesis[$today] = $masterSesis->pluck('name', 'id')->all();
            $kelases[$today] = Classroom::pluck('name', 'id')->all();
            $allJadwal[$today] = [];
        }

        return response()->json([
            'jadwal' => $tglJadwal,
            'ruang' => $ruangs,
            'sesi' => $sesis,
            'kelas' => $kelases,
            'all_jadwal' => $allJadwal,
        ]);
    }

    /**
     * Dapatkan daftar kelas berdasarkan jadwal pada tanggal tertentu (Port CI4 Cbtstatus::getJadwalKelas).
     */
    public function getJadwalKelas(Request $request): JsonResponse
    {
        $tgl = $request->query('tgl');
        if (! $tgl) {
            return response()->json([]);
        }

        $jadwals = ExamSchedule::with('questionBank')
            ->whereDate('start_time', $tgl)
            ->get();

        $allKelasIds = [];
        foreach ($jadwals as $j) {
            $scope = (array) ($j->questionBank?->classrooms_scope ?? []);
            foreach ($scope as $kId) {
                if ($kId && ! in_array($kId, $allKelasIds)) {
                    $allKelasIds[] = (int) $kId;
                }
            }
        }

        if (empty($allKelasIds)) {
            $kelas = Classroom::orderBy('name', 'asc')->get(['id as id_kelas', 'name as nama_kelas']);

            return response()->json($kelas);
        }

        $kelas = Classroom::whereIn('id', $allKelasIds)
            ->orderBy('name', 'asc')
            ->get(['id as id_kelas', 'name as nama_kelas']);

        return response()->json($kelas);
    }

    /**
     * Dapatkan daftar status siswa real-time (Port CI4 Cbtstatus::getStatusSiswa).
     */
    public function getStatusSiswa(Request $request): JsonResponse
    {
        $tgl = $request->query('tgl');
        $ruangFilter = $request->query('ruang');
        $sesiFilter = $request->query('sesi');
        $kelasFilter = $request->query('kelas');

        $now = now();
        $todayStr = $now->format('Y-m-d H:i:s');

        if (! $tgl) {
            return response()->json([
                'jadwals' => [],
                'sesisiswa' => [],
                'is_empty' => true,
                'today' => $todayStr,
            ]);
        }

        $scope = ProctorScope::resolve($request->user());

        $jadwalsQuery = ExamSchedule::with(['questionBank.subject'])
            ->whereDate('start_time', $tgl)
            ->when(! $scope->unrestricted, fn ($q) => $q->whereIn('id', $scope->scheduleIds() ?: [0]))
            ->orderBy('jam_ke', 'asc');

        $jadwals = $jadwalsQuery->get();

        if ($jadwals->isEmpty()) {
            return response()->json([
                'jadwals' => [],
                'sesisiswa' => [],
                'is_empty' => true,
                'today' => $todayStr,
            ]);
        }

        $jadwalIds = $jadwals->pluck('id')->all();
        $allKelasIds = [];
        $formattedJadwals = [];

        foreach ($jadwals as $jadwal) {
            $classScope = array_values(array_filter((array) ($jadwal->questionBank?->classrooms_scope ?? [])));
            foreach ($classScope as $kId) {
                if (! in_array($kId, $allKelasIds)) {
                    $allKelasIds[] = $kId;
                }
            }

            $formattedJadwals[] = [
                'id_jadwal' => $jadwal->id,
                'tgl_mulai' => $jadwal->start_time?->format('Y-m-d H:i:s') ?? $todayStr,
                'tgl_selesai' => $jadwal->end_time?->format('Y-m-d H:i:s') ?? $todayStr,
                'durasi_ujian' => (int) $jadwal->duration_minutes,
                'jam_ke' => (int) ($jadwal->jam_ke ?? 1),
                'pelanggaran' => $jadwal->monitor_pelanggaran ? '1' : '0',
                'token' => $jadwal->require_token ? '1' : '0',
                'token_value' => $jadwal->token ?? '',
                'bank' => [
                    'bank_kode' => $jadwal->questionBank?->code ?? $jadwal->title,
                    'bank_kelas' => array_map(fn ($cid) => ['kelas_id' => $cid], $classScope),
                    'soal_agama' => Agama::nilai($jadwal->questionBank?->soal_agama),
                    'mapel' => [
                        'kode' => $jadwal->questionBank?->subject?->code ?? '',
                        'nama_mapel' => $jadwal->questionBank?->subject?->name ?? $jadwal->questionBank?->name ?? $jadwal->title,
                    ],
                ],
            ];
        }

        // Query siswa sesuai filter ruang/sesi/kelas
        $studentQuery = Student::query()
            ->with(['classroom', 'examAllocation.examRoom', 'examAllocation.examSession']);

        if ($kelasFilter) {
            $studentQuery->where('classroom_id', $kelasFilter);
        } elseif (! empty($allKelasIds)) {
            $studentQuery->whereIn('classroom_id', $allKelasIds);
        }

        if ($ruangFilter || $sesiFilter) {
            $studentQuery->whereHas('studentExamAllocations', function ($a) use ($ruangFilter, $sesiFilter) {
                if ($ruangFilter) {
                    $a->where('exam_room_id', $ruangFilter);
                }
                if ($sesiFilter) {
                    $a->where('exam_session_id', $sesiFilter);
                }
            });
        }

        if (! $scope->unrestricted) {
            $scope->constrainStudents($studentQuery, $jadwals->first()->id);
        }

        $students = $studentQuery->orderBy('name', 'asc')->get();

        if ($students->isEmpty()) {
            return response()->json([
                'jadwals' => $formattedJadwals,
                'sesisiswa' => [],
                'is_empty' => true,
                'today' => $todayStr,
            ]);
        }

        $studentIds = $students->pluck('id')->all();

        // Ambil data ExamAttempt untuk semua jadwal dan siswa ini
        $attempts = ExamAttempt::whereIn('exam_schedule_id', $jadwalIds)
            ->whereIn('student_id', $studentIds)
            ->get();

        $cbtMap = [];
        foreach ($attempts as $att) {
            $lamaUjianDetik = 0;
            if ($att->started_at) {
                $end = $att->completed_at ?: $now;
                $lamaUjianDetik = max(0, $end->diffInSeconds($att->started_at));
            }
            $hours = floor($lamaUjianDetik / 3600);
            $minutes = floor(($lamaUjianDetik % 3600) / 60);
            $seconds = $lamaUjianDetik % 60;
            $lamaFormatted = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            $statusVal = match ($att->status) {
                'completed' => '2',
                'blocked' => '9',
                default => '1',
            };

            $cbtMap[$att->student_id][] = (object) [
                'id_cbt_siswa' => $att->id,
                'id_jadwal' => $att->exam_schedule_id,
                'id_siswa' => $att->student_id,
                'lama_ujian' => $lamaFormatted,
                'mulai' => $att->started_at?->format('Y-m-d H:i:s'),
                'reset_izin' => empty($att->session_token) ? '1' : '0',
                'reset_waktu' => (string) ($att->extra_time_minutes > 0 ? 1 : 0),
                'selesai' => $att->completed_at?->format('Y-m-d H:i:s'),
                'status' => $statusVal,
                'remedial_attempt' => (int) ($att->remedial_attempts ?? 0),
                'pelanggaran' => (object) [
                    'ringan' => (int) $att->violations_ringan,
                    'sedang' => (int) $att->violations_sedang,
                    'berat' => (int) $att->violations_berat,
                ],
            ];
        }

        $sesisiswa = [];
        foreach ($students as $st) {
            $alloc = $st->examAllocation;
            $sesisiswa[] = [
                'siswa_id' => $st->id,
                'kelas_id' => $st->classroom_id,
                'ruang_id' => $alloc?->exam_room_id ?? 0,
                'sesi_id' => $alloc?->exam_session_id ?? 0,
                'siswa' => (object) [
                    'id_siswa' => $st->id,
                    'nama' => $st->name,
                    'nis' => $st->nis,
                    'nisn' => $st->nisn,
                    'agama' => $st->religion ?? '-',
                    'agama_kode' => Agama::kode($st->religion) ?? '',
                ],
                'kelas' => (object) [
                    'id_kelas' => $st->classroom_id,
                    'kode_kelas' => $st->classroom?->name ?? '-',
                    'nama_kelas' => $st->classroom?->name ?? '-',
                ],
                'ruang' => (object) [
                    'id_ruang' => $alloc?->exam_room_id ?? 0,
                    'kode_ruang' => $alloc?->examRoom?->code ?? '-',
                    'nama_ruang' => $alloc?->examRoom?->name ?? '-',
                ],
                'sesi' => (object) [
                    'id_sesi' => $alloc?->exam_session_id ?? 0,
                    'kode_sesi' => $alloc?->examSession?->code ?? '-',
                    'nama_sesi' => $alloc?->examSession?->name ?? '-',
                ],
                'peserta' => $st->participant_number ? (object) ['nomor_peserta' => $st->participant_number] : null,
                'cbtsiswa' => $cbtMap[$st->id] ?? [],
            ];
        }

        $payload = [
            'jadwals' => $formattedJadwals,
            'sesisiswa' => $sesisiswa,
            'is_empty' => empty($sesisiswa),
            'today' => $todayStr,
        ];

        $payloadJson = json_encode($payload);
        $etag = '"'.md5($payloadJson).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders(['ETag' => $etag]);
        }

        return response()->json($payload)
            ->withHeaders(['ETag' => $etag, 'Cache-Control' => 'no-cache']);
    }

    /**
     * Terapkan aksi massal/batch (Port CI4 Cbtstatus::applyAction).
     */
    public function applyAction(Request $request): JsonResponse
    {
        $raw = $request->input('data');
        if (is_string($raw)) {
            $datas = json_decode($raw);
        } elseif (is_array($raw) || is_object($raw)) {
            $datas = (object) $raw;
        } else {
            $datas = json_decode($request->getContent());
        }

        if (! $datas) {
            return response()->json(['status' => false, 'message' => 'Data tidak valid']);
        }

        $reset = $datas->reset ?? [];
        $force = $datas->force ?? [];
        $ulang = $datas->ulang ?? [];
        $blokir = $datas->blokir ?? [];
        $unblokir = $datas->unblokir ?? [];

        $resultFlags = [
            'update_reset' => false,
            'update_selesai' => false,
            'update_ulangi' => false,
        ];

        $userId = $request->user()?->id;
        $ip = $request->ip();

        // 1. Reset Izin Login (menghapus session_token pada ExamAttempt)
        if (! empty($reset)) {
            $resultFlags['update_reset'] = true;
            foreach ($reset as $rItem) {
                $cbtIds = (array) ($rItem->id_cbt_siswa ?? []);
                if (! empty($cbtIds)) {
                    ExamAttempt::whereIn('id', $cbtIds)->update([
                        'session_token' => null,
                    ]);

                    foreach ($cbtIds as $cid) {
                        ExamProctorAction::create([
                            'exam_attempt_id' => $cid,
                            'proctor_user_id' => $userId,
                            'action_type' => 'reset_login',
                            'reason' => 'Reset izin login massal',
                            'parameters' => [],
                            'ip_address' => $ip,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        // 2. Paksa Selesai
        if (! empty($force)) {
            $resultFlags['update_selesai'] = true;
            $paksaAction = app(PaksaSelesaiPesertaAction::class);
            foreach ($force as $fItem) {
                $cbtIds = (array) ($fItem->id_cbt_siswa ?? []);
                foreach ($cbtIds as $cid) {
                    $attempt = ExamAttempt::find($cid);
                    if ($attempt && $attempt->status !== 'completed') {
                        try {
                            $paksaAction->execute($attempt, 'Diselesaikan paksa via monitoring', $userId, $ip);
                        } catch (\Throwable $e) {
                            $attempt->update([
                                'status' => 'completed',
                                'completed_at' => now(),
                                'proctor_note' => 'Diselesaikan paksa via monitoring',
                            ]);
                        }
                    }
                }
            }
        }

        // 3. Ulangi Ujian (hapus jawaban, nilai, dan attempt agar mulai dari nol)
        if (! empty($ulang)) {
            $resultFlags['update_ulangi'] = true;
            foreach ($ulang as $uItem) {
                $idJadwal = (int) ($uItem->id_jadwal ?? 0);
                $siswaIds = (array) ($uItem->id_siswa ?? []);
                $cbtIds = (array) ($uItem->id_cbt_siswa ?? []);

                if ($idJadwal && ! empty($siswaIds)) {
                    ExamAnswer::whereIn('exam_attempt_id', $cbtIds)->delete();
                    ExamResult::where('exam_schedule_id', $idJadwal)
                        ->whereIn('student_id', $siswaIds)
                        ->delete();
                    ExamActivityLog::where('exam_schedule_id', $idJadwal)
                        ->whereIn('student_id', $siswaIds)
                        ->delete();

                    if (! empty($cbtIds)) {
                        ExamAttempt::whereIn('id', $cbtIds)->delete();
                    }
                }
            }
        }

        // 4. Blokir Ujian
        if (! empty($blokir)) {
            foreach ($blokir as $bItem) {
                $cbtIds = (array) ($bItem->id_cbt_siswa ?? []);
                if (! empty($cbtIds)) {
                    ExamAttempt::whereIn('id', $cbtIds)->update(['status' => 'blocked']);
                    foreach ($cbtIds as $cid) {
                        ExamProctorAction::create([
                            'exam_attempt_id' => $cid,
                            'proctor_user_id' => $userId,
                            'action_type' => 'block_student',
                            'reason' => 'Diblokir oleh pengawas',
                            'parameters' => [],
                            'ip_address' => $ip,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        // 5. Buka Blokir
        if (! empty($unblokir)) {
            foreach ($unblokir as $ubItem) {
                $cbtIds = (array) ($ubItem->id_cbt_siswa ?? []);
                if (! empty($cbtIds)) {
                    ExamAttempt::whereIn('id', $cbtIds)->update(['status' => 'in_progress']);
                    foreach ($cbtIds as $cid) {
                        ExamProctorAction::create([
                            'exam_attempt_id' => $cid,
                            'proctor_user_id' => $userId,
                            'action_type' => 'unblock_student',
                            'reason' => 'Blokir dibuka oleh pengawas',
                            'parameters' => [],
                            'ip_address' => $ip,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Aksi berhasil diterapkan',
            'data' => $resultFlags,
        ]);
    }

    /**
     * Reset login izin peserta (Port CI4 Cbtstatus::resetLogin).
     */
    public function resetLogin(Request $request): JsonResponse
    {
        $idCbtSiswa = (int) ($request->input('id_cbt_siswa') ?: $request->input('attempt_id'));
        if (! $idCbtSiswa) {
            return response()->json(['status' => false, 'message' => 'ID tidak valid'], 422);
        }

        $attempt = ExamAttempt::find($idCbtSiswa);
        if (! $attempt) {
            return response()->json(['status' => false, 'message' => 'Data ujian tidak ditemukan'], 404);
        }

        $attempt->update(['session_token' => null]);

        ExamProctorAction::create([
            'exam_attempt_id' => $attempt->id,
            'proctor_user_id' => $request->user()?->id,
            'action_type' => 'reset_login',
            'reason' => 'Reset login individual',
            'parameters' => [],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['status' => true, 'message' => 'Reset login berhasil']);
    }

    /**
     * Reset/Tambah waktu peserta (Port CI4 Cbtstatus::resetWaktu).
     */
    public function resetWaktu(Request $request): JsonResponse
    {
        $idCbtSiswa = (int) ($request->input('id_cbt_siswa') ?: $request->input('attempt_id'));
        $tambahMenit = (int) ($request->input('tambah_menit') ?? 15);

        if (! $idCbtSiswa) {
            return response()->json(['status' => false, 'message' => 'ID tidak valid'], 422);
        }

        $attempt = ExamAttempt::find($idCbtSiswa);
        if (! $attempt) {
            return response()->json(['status' => false, 'message' => 'Data ujian tidak ditemukan'], 404);
        }

        $attempt->increment('extra_time_minutes', $tambahMenit);

        ExamProctorAction::create([
            'exam_attempt_id' => $attempt->id,
            'proctor_user_id' => $request->user()?->id,
            'action_type' => 'add_time',
            'reason' => "Tambah waktu {$tambahMenit} menit",
            'parameters' => ['added_minutes' => $tambahMenit],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['status' => true, 'message' => "Waktu ditambah {$tambahMenit} menit"]);
    }

    /**
     * Reset timer peserta (Port CI4 Cbtstatus::resetTimer).
     */
    public function resetTimer(Request $request): JsonResponse
    {
        $idCbtSiswa = (int) ($request->input('id_cbt_siswa') ?: $request->input('attempt_id'));
        $resetMode = (string) $request->input('reset');

        if (! $idCbtSiswa || $resetMode === '') {
            return response()->json(['status' => false, 'message' => 'Data tidak valid'], 422);
        }

        $attempt = ExamAttempt::find($idCbtSiswa);
        if (! $attempt) {
            return response()->json(['status' => false, 'message' => 'Data ujian tidak ditemukan'], 404);
        }

        if ($resetMode === '1') {
            // Reset dari awal
            $attempt->update([
                'started_at' => now(),
                'extra_time_minutes' => 0,
            ]);
        } elseif ($resetMode === '3') {
            // Paksa selesai
            $attempt->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }

        ExamProctorAction::create([
            'exam_attempt_id' => $attempt->id,
            'proctor_user_id' => $request->user()?->id,
            'action_type' => 'reset_timer',
            'reason' => "Reset timer mode {$resetMode}",
            'parameters' => ['mode' => $resetMode],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['status' => true, 'message' => 'Reset waktu berhasil']);
    }

    /**
     * Dapatkan siswa yang sedang ujian & selesai per jadwal (Port CI4 Cbtstatus::getSiswaUjian).
     */
    public function getSiswaUjian(Request $request): JsonResponse
    {
        $idJadwal = (int) $request->query('id_jadwal');
        if (! $idJadwal) {
            return response()->json(['status' => false, 'message' => 'ID Jadwal diperlukan'], 422);
        }

        $jadwal = ExamSchedule::find($idJadwal);
        if (! $jadwal) {
            return response()->json(['status' => false, 'message' => 'Jadwal tidak ditemukan'], 404);
        }

        $attempts = ExamAttempt::with(['student.classroom'])
            ->where('exam_schedule_id', $idJadwal)
            ->get();

        $sedang = [];
        $selesai = [];

        foreach ($attempts as $att) {
            $row = [
                'id_cbt_siswa' => $att->id,
                'id_siswa' => $att->student_id,
                'id_jadwal' => $att->exam_schedule_id,
                'mulai' => $att->started_at?->format('Y-m-d H:i:s'),
                'selesai' => $att->completed_at?->format('Y-m-d H:i:s'),
                'status' => $att->status === 'completed' ? '2' : ($att->status === 'blocked' ? '9' : '1'),
                'nama' => $att->student?->name,
                'nis' => $att->student?->nis,
                'nisn' => $att->student?->nisn,
                'nama_kelas' => $att->student?->classroom?->name,
            ];

            if ($att->status === 'completed') {
                $selesai[] = $row;
            } else {
                $sedang[] = $row;
            }
        }

        return response()->json([
            'status' => true,
            'jadwal' => $jadwal,
            'stats' => [
                'total' => $attempts->count(),
                'sedang' => count($sedang),
                'selesai' => count($selesai),
            ],
            'sedang_ujian' => $sedang,
            'selesai' => $selesai,
        ]);
    }

    /**
     * Dapatkan daftar siswa yang belum mulai ujian (Port CI4 Cbtstatus::getSiswaBelumUjian).
     */
    public function getSiswaBelumUjian(Request $request): JsonResponse
    {
        $idJadwal = (int) $request->query('id_jadwal');
        if (! $idJadwal) {
            return response()->json(['status' => false, 'message' => 'ID Jadwal diperlukan'], 422);
        }

        $jadwal = ExamSchedule::with('questionBank')->find($idJadwal);
        if (! $jadwal) {
            return response()->json(['status' => false, 'message' => 'Jadwal tidak ditemukan'], 404);
        }

        $scopeClassrooms = (array) ($jadwal->questionBank?->classrooms_scope ?? []);
        if (empty($scopeClassrooms)) {
            return response()->json(['status' => true, 'belum_ujian' => []]);
        }

        $attemptedStudentIds = ExamAttempt::where('exam_schedule_id', $idJadwal)
            ->pluck('student_id')
            ->all();

        $belumUjian = Student::with('classroom')
            ->whereIn('classroom_id', $scopeClassrooms)
            ->whereNotIn('id', $attemptedStudentIds)
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn ($s) => [
                'id_siswa' => $s->id,
                'nama' => $s->name,
                'nis' => $s->nis,
                'nisn' => $s->nisn,
                'nama_kelas' => $s->classroom?->name,
            ]);

        return response()->json([
            'status' => true,
            'belum_ujian' => $belumUjian,
        ]);
    }

    /**
     * Live stats polling untuk dashboard monitoring (Port CI4 Cbtstatus::getLiveStats).
     */
    public function getLiveStats(Request $request, LiveExamStatsService $statsService): JsonResponse
    {
        $tgl = $request->query('tgl') ?: now()->format('Y-m-d');
        $scope = ProctorScope::resolve($request->user());

        $payload = $statsService->build($tgl, $scope);

        // Ubah kunci ke format jadwals CI4
        $ci4Jadwals = array_map(function ($j) {
            return [
                'id_jadwal' => $j['schedule_id'],
                'nama_mapel' => $j['mapel'],
                'bank_kode' => $j['title'],
                'durasi_ujian' => $j['duration_minutes'],
                'jam_ke' => $j['jam_ke'],
                'tgl_mulai' => $j['start_time'],
                'tgl_selesai' => $j['end_time'],
                'expired' => $j['expired'],
                'use_token' => $j['require_token'],
                'total' => $j['terdaftar'] ?: $j['total'],
                'sedang' => $j['sedang'],
                'selesai' => $j['selesai'],
                'belum' => $j['belum'],
                'diblokir' => $j['diblokir'],
                'pct_selesai' => $j['pct_selesai'],
                'sisa_waktu_avg_detik' => $j['sisa_waktu_terlama_detik'],
                'selesai_terakhir' => $j['selesai_terakhir'],
            ];
        }, $payload['jadwal'] ?? []);

        $responsePayload = [
            'status' => true,
            'today' => now()->format('Y-m-d H:i:s'),
            'jadwals' => $ci4Jadwals,
        ];

        $payloadJson = json_encode($responsePayload);
        $etag = '"'.md5($payloadJson).'"';

        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders(['ETag' => $etag]);
        }

        return response()->json($responsePayload)
            ->withHeaders(['ETag' => $etag, 'Cache-Control' => 'no-cache']);
    }
}
