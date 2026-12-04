<?php

namespace App\Http\Controllers\Api;

use App\Actions\Exam\CatatPelanggaranAction;
use App\Actions\Exam\SelesaiUjianAction;
use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Jobs\RecalculateExamScheduleScore;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\Student;
use App\Services\PengacakOpsi;
use App\Services\ScoringRecalculator;
use App\Support\Agama;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * REST API v1 untuk klien CBT eksternal (Exam Browser / Electron).
 *
 * Port dari `App\Controllers\ApiCbt` (CI4) — endpoint:
 *   /jadwal, /soal, /save-jawaban, /submit, /audit, /ping
 *
 * Keamanan (PRD 9.3): kunci jawaban TIDAK dikirim ke klien.
 * Autentikasi: Authorization: Bearer <token> (User.api_token),
 * divisatukan dengan /api/v1/auth melalui ApiTokenMiddleware.
 */
class ApiCbtController extends Controller
{
    public function __construct(protected ScoringRecalculator $recalculator) {}

    /* ------------------------------------------------------------------
     | Resolusi siswa dari token API
     ------------------------------------------------------------------ */

    protected function student(Request $request): ?Student
    {
        $user = $request->attributes->get('api_user');

        return $user?->student;
    }

    /**
     * Paritas dengan jalur web (authorizeAttemptToken): attempt yang memiliki
     * session_token wajib mengirimkannya — token dikirim klien via field
     * `session_token` atau header `X-Exam-Token`. Attempt tanpa token (data lama)
     * tetap dilayani; reset sesi pengawas mengosongkan token sehingga attempt
     * yang disita token-nya otomatis tertolak.
     */
    protected function authorizeApiAttempt(Request $request, ExamAttempt $attempt): ?JsonResponse
    {
        if (! $this->apiAttemptTokenValid($request, $attempt)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian tidak valid atau telah direset. Mulai ulang sesi.',
            ], 403);
        }

        return null;
    }

    /**
     * Varian boolean untuk konteks batch (audit) di mana satu attempt tidak valid
     * tidak boleh menjatuhkan seluruh request.
     */
    protected function apiAttemptTokenValid(Request $request, ExamAttempt $attempt, ?string $tokenOverride = null): bool
    {
        if ($attempt->session_token === null) {
            return true;
        }

        $token = $tokenOverride
            ?? $request->input('session_token')
            ?? $request->header('X-Exam-Token');

        return is_string($token) && hash_equals($attempt->session_token, $token);
    }

    /* ------------------------------------------------------------------
     | GET /cbt/api/jadwal — jadwal aktif untuk siswa terautentikasi
     ------------------------------------------------------------------ */

    public function jadwal(Request $request): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Akun siswa tidak ditemukan.',
            ], 404);
        }

        $now = Carbon::now();

        $schedules = ExamSchedule::with(['questionBank.subject', 'examType'])
            ->where('status', 'active')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->orderBy('start_time')
            ->get()
            ->filter(fn (ExamSchedule $s) => Agama::cocok($s->questionBank?->soal_agama, $student->religion))
            ->values();

        // Alokasi siswa (ruang/sesi/meja) tidak memiliki foreign key ke jadwal
        // di skema ini, hence diambil sebagai informasi pendukung siswa.
        $allocation = $student->studentExamAllocations()
            ->with(['examRoom', 'examSession'])
            ->latest('id')
            ->first();

        $list = $schedules->map(function (ExamSchedule $s) use ($student, $allocation) {
            $attempt = ExamAttempt::where([
                'exam_schedule_id' => $s->id,
                'student_id' => $student->id,
            ])->orderBy('id', 'desc')->first();

            return [
                'id' => $s->id,
                'id_jadwal' => $s->id,
                'kode' => $s->id,
                'title' => $s->title,
                'mapel' => $s->questionBank?->subject?->name ?? $s->questionBank?->name ?? '-',
                'guru' => $s->questionBank?->teacher?->name ?? '-',
                'tanggal' => $s->start_time?->format('Y-m-d H:i') ?? null,
                'start_time' => $s->start_time?->toIso8601String(),
                'end_time' => $s->end_time?->toIso8601String(),
                'durasi' => (int) $s->duration_minutes,
                'status' => $s->status,
                'keterangan' => null,
                'token' => $s->token,
                'use_token' => (bool) $s->require_token,
                'token_expires_at' => $s->token_expires_at?->toIso8601String(),
                // Jumlah butir yang benar-benar diterima siswa, bukan kuota rencana
                // di kolom bank: attempt memakai seed-nya sendiri.
                'jumlah_soal' => $attempt
                    ? count($attempt->question_order_seed ?? [])
                    : ($s->questionBank?->questions()->ditampilkan()->count() ?? 0),
                'kelas' => $student->classroom?->name ?? '-',
                'kkm' => (float) $s->kkm,
                'remedial_max_attempts' => (int) $s->remedial_max_attempts,
                'allocation' => $allocation ? [
                    'room' => $allocation->examRoom?->name ?? '-',
                    'session' => $allocation->examSession?->name ?? '-',
                    'seat_number' => $allocation->seat_number ?? null,
                ] : null,
                'current_attempt' => $attempt ? [
                    'id' => $attempt->id,
                    'status' => $attempt->status,
                    'started_at' => $attempt->started_at?->toIso8601String(),
                    'remaining_seconds' => $attempt->status === 'in_progress'
                        ? $attempt->getRemainingSeconds()
                        : 0,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => $list->count().' jadwal tersedia.',
            'data' => $list->values(),
        ]);
    }

    /* ------------------------------------------------------------------
     | GET /cbt/api/soal?jadwalId=... — butir soal (TANPA kunci jawaban)
     ------------------------------------------------------------------ */

    public function soal(Request $request): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Akun siswa tidak ditemukan.',
            ], 404);
        }

        $scheduleId = (int) ($request->input('jadwalId') ?? $request->input('id_jadwal') ?? 0);

        if ($scheduleId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter jadwalId dibutuhkan.',
            ], 400);
        }

        $schedule = ExamSchedule::with('questionBank')->find($scheduleId);

        if (! $schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ujian tidak ditemukan.',
            ], 404);
        }

        // Siswa harus teralokasi (apa pun jadwal — alokasi tidak terikat jadwal
        // di skema ini) atau sudah memiliki attempt pada jadwal ini.
        $allowed = $student->studentExamAllocations()->exists();

        if (! $allowed) {
            $allowed = ExamAttempt::where([
                'exam_schedule_id' => $schedule->id,
                'student_id' => $student->id,
            ])->exists();
        }

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak terdaftar dalam jadwal ujian ini.',
            ], 403);
        }

        $attempt = ExamAttempt::where([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
        ])->orderBy('id', 'desc')->first();

        // Siswa yang belum memulai tidak boleh membuka jadwal agama lain lewat
        // URL langsung; attempt yang sudah berjalan tetap dilayani agar tidak
        // terputus hanya karena data agama diperbaiki saat ujian berlangsung.
        if (! $attempt && ! Agama::cocok($schedule->questionBank?->soal_agama, $student->religion)) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ujian ini bukan untuk agama Anda.',
            ], 403);
        }

        // Jalur tanpa attempt mengembalikan butir **bank**, jadi ia hanya boleh dipakai
        // saat jadwal benar-benar terbuka. Tanpa penjaga ini, satu token siswa bisa
        // membaca seluruh butir jadwal berstatus draft atau jadwal yang belum/sudah
        // dimulai — isi ujian bocor sebelum proktor membuka pintu. Attempt milik siswa
        // sendiri tetap dilayani (seed-nya tidak menambah butir baru).
        if (! $attempt && ! $schedule->isCurrentlyOpen()) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ujian ini belum dibuka atau sudah ditutup.',
            ], 403);
        }

        // Paritas batas ukuran dengan jalur web — `answer` tidak tervalidasi
        // bentuknya, jadi payload raksasa bisa membengkakkan exam_answers.answer.
        if (strlen((string) json_encode($request->input('answer'))) > 65536) {
            return response()->json([
                'success' => false,
                'message' => 'Ukuran jawaban melebihi batas maksimum.',
            ], 422);
        }

        // Butir yang sama dengan yang di-seed saat ujian mulai: attempt memakai seed-nya,
        // yang belum memulai memakai daftar butir bank bertanda tampil.
        $questions = collect();

        if ($schedule->questionBank) {
            $query = $schedule->questionBank->questions();

            if ($attempt) {
                $query->whereIn('id', $attempt->idButir());
            } else {
                $query->ditampilkan();
            }

            $questions = $query->with('parent')->get();
        }

        $out = $questions->map(function (Question $q) use ($attempt, $schedule) {
            $saved = $attempt?->answers->firstWhere('question_id', $q->id);

            // Menjodohkan tidak punya "opsi" dalam arti PG: kirim bentuk tampilannya
            // (baris kiri + kumpulan kanan) supaya klien tidak merender ['left','right'].
            $menjodohkan = $q->question_type === QuestionType::MATCHING
                ? $q->tampilanMenjodohkan(
                    (bool) $schedule?->randomize_options,
                    ($attempt?->id ?? 0).'-'.$q->id,
                    $saved?->answer
                )
                : null;

            $pgkk = $q->adalahBenarSalah() ? $q->tampilanBenarSalah($saved?->answer) : null;

            // PG/PGK: acak opsi dengan huruf tampilan; jawaban tersimpan
            // (huruf kanonik) diterjemahkan ke huruf tampilan. Soal interaktif
            // (hotspot/numberline) tidak ikut — jawabannya bukan huruf opsi.
            $interactionType = $q->interaction_type ?: $q->parent?->interaction_type;
            $isPilihan = ! $menjodohkan && ! $pgkk
                && in_array($q->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
                && ! in_array($interactionType, ['hotspot', 'numberline'], true);
            $benihOpsi = ($attempt?->id ?? 0).'-'.$q->id;
            $opsiAcak = ($isPilihan && $schedule?->randomize_options)
                ? PengacakOpsi::opsiTampil($q->options, $benihOpsi)
                : null;
            $jawabanTersimpan = $opsiAcak !== null
                ? PengacakOpsi::keTampilan($saved?->answer, $q->options, $benihOpsi)
                : $saved?->answer;

            return [
                'id' => $q->id,
                'id_soal' => $q->id,
                'nomor' => (int) $q->number,
                'tipe' => $q->question_type?->value,
                'butir_soal' => $q->content,
                // Opsi dikirim; KUNCI JAWABAN dikecualikan (PRD 9.3).
                'opsi' => ($menjodohkan || $pgkk) ? [] : ($opsiAcak !== null
                    ? collect($opsiAcak)->map(fn ($teks, $kode) => ['kode' => $kode, 'label' => $teks])->values()->all()
                    : (is_array($q->options)
                        ? (function () use ($q) {
                            $out = [];
                            $i = 0;
                            foreach ($q->options as $kode => $label) {
                                $out[] = [
                                    'kode' => is_int($kode) ? chr(65 + $i) : (string) $kode,
                                    'label' => is_array($label) ? ($label['label'] ?? $label['teks'] ?? '') : (string) $label,
                                ];
                                $i++;
                            }

                            return $out;
                        })()
                        : [])),
                'menjodohkan' => $menjodohkan,
                'pgkk' => $pgkk,
                'jawaban_tersimpan' => $jawabanTersimpan,
                'is_doubtful' => (bool) ($saved?->is_doubtful ?? false),
                'revision_version' => $saved?->revision_version ?? 0,
            ];
        })->values();

        $remaining = 0;
        if ($attempt && $attempt->status === 'in_progress') {
            $remaining = $attempt->getRemainingSeconds();
        }

        return response()->json([
            'success' => true,
            'message' => $out->count().' butir soal.',
            'data' => [
                'jadwal_id' => $schedule->id,
                'total' => $out->count(),
                'remaining_seconds' => $remaining,
                'questions' => $out,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | POST /cbt/api/save-jawaban — autosave idempoten (1 record)
     ------------------------------------------------------------------ */

    public function saveJawaban(Request $request): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Akun siswa tidak ditemukan.',
            ], 404);
        }

        $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['required'],
            'is_doubtful' => ['nullable', 'boolean'],
        ]);

        $attempt = ExamAttempt::with('examSchedule')->find($request->input('attempt_id'));

        if ($attempt->student_id !== $student->id) {
            return response()->json([
                'success' => false,
                'message' => 'Attempt tidak milik Anda.',
            ], 403);
        }

        if ($ditolak = $this->authorizeApiAttempt($request, $attempt)) {
            return $ditolak;
        }

        if ($attempt->status !== 'in_progress' || $attempt->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian tidak aktif atau waktu telah habis.',
            ], 403);
        }

        // Validasi `exists:questions,id` saja tidak cukup: klien bisa mengirim id butir
        // cadangan bank yang tidak diujikan, dan barisnya ikut dijumlahkan saat scoring.
        if (! $attempt->adakahButir((int) $request->input('question_id'))) {
            return response()->json([
                'success' => false,
                'message' => 'Butir soal ini bukan bagian ujian Anda.',
            ], 403);
        }

        // Jawaban PG/PGK datang sebagai huruf tampilan — petakan ke huruf
        // kanonik sebelum disimpan (scoring lewat antrean saat submit).
        $answerInput = $request->input('answer');
        $question = Question::with('parent')->find((int) $request->input('question_id'));
        $interactionType = $question?->interaction_type ?: $question?->parent?->interaction_type;

        if ($question
            && $attempt->examSchedule?->randomize_options
            && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
            && ! in_array($interactionType, ['hotspot', 'numberline'], true)) {
            $answerInput = PengacakOpsi::keKanonik($answerInput, $question->options, $attempt->id.'-'.$question->id);
        }

        // Bentuk jawaban dikirim apa adanya: cast 'array' pada ExamAnswer yang
        // mengurus encoding. `json_encode()` manual di sini menghasilkan double-
        // encode ('["A"]' → '"[\"A\"]"') sehingga skor ikut rusak.
        $answer = $attempt->answers()->updateOrCreate(
            ['question_id' => $request->input('question_id')],
            [
                'answer' => $answerInput,
                'is_doubtful' => $request->boolean('is_doubtful', false),
                'answered_at' => Carbon::now(),
            ]
        );

        // Bukan scoring instan di API — scoring lewat antrean saat submit
        // (FR-SC-02), agar endpoint simpan jawaban ringan (≤300 ms p95).

        Log::info('cbt.api.save_jawaban', [
            'attempt_id' => $attempt->id,
            'student_id' => $student->id,
            'question_id' => $request->input('question_id'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jawaban diterima.',
            'data' => [
                'question_id' => $answer->question_id,
                'revision_version' => $answer->revision_version,
                'remaining_seconds' => $attempt->fresh()->getRemainingSeconds(),
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | POST /cbt/api/submit — finalisasi ujian + antrekan scoring
     ------------------------------------------------------------------ */

    public function submit(Request $request): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Akun siswa tidak ditemukan.',
            ], 404);
        }

        $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'auto_from_timer' => ['nullable', 'boolean'],
        ]);

        $attempt = ExamAttempt::with('examSchedule')->find($request->input('attempt_id'));

        if ($attempt->student_id !== $student->id) {
            return response()->json([
                'success' => false,
                'message' => 'Attempt tidak milik Anda.',
            ], 403);
        }

        if ($ditolak = $this->authorizeApiAttempt($request, $attempt)) {
            return $ditolak;
        }

        // Paritas jalur web: attempt terkunci tidak boleh diselesaikan siswa.
        if ($attempt->status === 'blocked') {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ujian terkunci. Hubungi pengawas ruang.',
            ], 422);
        }

        // Durasi minimal pengerjaan soal — paritas StudentExamController::finish.
        // Attempt kedaluwarsa (sisa waktu 0) tetap boleh; auto_from_timer dari
        // klien tidak dipercaya, jadi patrolnya tetap pada sisa waktu server.
        $minAnswerMinutes = (int) ($attempt->examSchedule?->min_answer_minutes ?? 0);
        if ($attempt->status === 'in_progress' && $minAnswerMinutes > 0 && $attempt->started_at) {
            $elapsedSeconds = (int) $attempt->started_at->diffInSeconds(now());
            if ($attempt->getRemainingSeconds() > 0 && $elapsedSeconds < $minAnswerMinutes * 60) {
                $sisaDetik = $minAnswerMinutes * 60 - $elapsedSeconds;

                return response()->json([
                    'success' => false,
                    'message' => 'Ujian belum mencapai durasi minimal pengerjaan. Sisa waktu tunggu ±'.ceil($sisaDetik / 60).' menit.',
                    'data' => ['sisa_detik' => $sisaDetik],
                ], 422);
            }
        }

        try {
            $result = app(SelesaiUjianAction::class)->execute($attempt);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        // Antrekan perhitungan ulang nilai (FR-SC-02) — tidak menunggu,
        // agar submit responsif bagi klien.
        RecalculateExamScheduleScore::dispatch($attempt->exam_schedule_id);

        return response()->json([
            'success' => true,
            'message' => $request->boolean('auto_from_timer', false)
                ? 'Ujian ditutup otomatis (waktu habis).'
                : 'Jawaban diterima. Ujian selesai.',
            'data' => [
                'attempt_id' => $attempt->id,
                'status' => 'completed',
                'total_answered' => $result->total_answered,
                'queued_scoring' => true,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     | POST /cbt/api/audit — batch flush log aktivitas (offline queue)
     ------------------------------------------------------------------ */

    public function audit(Request $request, CatatPelanggaranAction $pelanggaran): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Akun siswa tidak ditemukan.',
            ], 404);
        }

        $request->validate([
            'activities' => ['sometimes', 'array'],
            // max:50 = lebar kolom exam_activity_logs.event_type. Aturan max:64 yang lama
            // meloloskan nilai 51–64 karakter ke database, tempatnya dipotong diam-diam
            // (MariaDB non-strict) atau menggagalkan seluruh batch (strict mode).
            'activities.*.type' => ['sometimes', 'string', 'max:50'],
            'activities.*.attempt_id' => ['sometimes', 'integer'],
            'activities.*.ts' => ['sometimes', 'numeric'],
            'activities.*.payload' => ['sometimes', 'array'],
            'session' => ['sometimes', 'array'],
        ]);

        $activities = $request->input('activities', []);
        $session = $request->input('session', []);
        $now = Carbon::now();

        // Exam Browser mengirim antrean offline-nya apa adanya, jadi id attempt di dalamnya
        // adalah data klien. Kolom exam_attempt_id punya foreign key: satu id palsu yang tidak
        // ada menghancurkan seluruh batch (baris-baris jujur siswa ikut hilang), dan id milik
        // siswa lain menulis jejak palsu ke attempt orang itu.
        $milikSiswa = ExamAttempt::where('student_id', $student->id)
            ->get(['id', 'status', 'started_at'])
            ->keyBy('id');

        $written = 0;
        $ditolak = 0;

        foreach (array_slice($activities, 0, 200) as $activity) {
            $activity = (array) $activity;

            $tipe = (string) ($activity['type'] ?? 'unknown');
            $payload = array_merge((array) ($activity['payload'] ?? []), [
                'client_session' => $session,
                'source' => 'exam_browser_api',
            ]);

            $attemptId = isset($activity['attempt_id']) ? (int) $activity['attempt_id'] : null;
            $attempt = $attemptId !== null ? $milikSiswa->get($attemptId) : null;

            if ($attemptId !== null && $attempt === null) {
                // Jejak tetap disimpan — penolakan itu sendiri bukti percobaan pemalsuan.
                $payload['attempt_id_ditolak'] = $attemptId;
                $ditolak++;
            }

            // Token sesi attempt (bila dikirim per-aktivitas atau top-level) harus
            // cocok — attempt yang disita token-nya tidak boleh menulis pelanggaran.
            $tokenOk = $attempt === null
                || $this->apiAttemptTokenValid($request, $attempt, $activity['session_token'] ?? null);

            if ($attempt !== null && ! $tokenOk) {
                $payload['attempt_token_ditolak'] = true;
                $ditolak++;
            }

            $terjadiPada = $this->waktuPeristiwa($activity['ts'] ?? null, $attempt, $now);

            // Pelanggaran yang masuk lewat jalur ini sebelumnya hanya menjadi baris log:
            // violations_ringan/sedang/berat dan auto_block_violations hanya pernah dinaikkan
            // oleh CatatPelanggaranAction (jalur web/session), jadi siswa yang memakai Exam
            // Browser tidak pernah tercatat melanggar sama sekali.
            if ($attempt !== null && $tokenOk && $attempt->status === 'in_progress' && ExamAttempt::tierForEvent($tipe) !== null) {
                $pelanggaran->execute($attempt, $tipe, $payload, $request->ip(), $terjadiPada);
            } else {
                ExamActivityLog::create([
                    'exam_attempt_id' => $attempt?->id,
                    'student_id' => $student->id,
                    'event_type' => $tipe,
                    'payload' => $payload,
                    'ip_address' => $request->ip(),
                    'occurred_at' => $terjadiPada,
                ]);
            }

            $written++;
        }

        return response()->json([
            'success' => true,
            'message' => 'Audit log diterima.',
            'data' => [
                'written' => $written,
                'received' => count($activities),
                'attempt_id_ditolak' => $ditolak,
            ],
        ]);
    }

    /**
     * Jam perangkat klien tidak dipakai mentah-mentah: peristiwa di masa depan membuat jendela
     * deduplikasi pelanggaran selalu terisi (pelanggaran asli ikut dianggap "baru dicatat"),
     * dan epoch rakasa ditolak kolom timestamp sehingga satu batch ikut gagal. Nilai dipotong
     * ke [waktu mulai attempt-nya, sekarang]; tanpa attempt, batas bawahnya epoch 0 — batas
     * kolom, bukan ambang karangan.
     */
    protected function waktuPeristiwa(mixed $ts, ?ExamAttempt $attempt, Carbon $now): Carbon
    {
        if (! is_numeric($ts)) {
            return $now;
        }

        $detik = (int) floor(((float) $ts) / 1000);

        $minimum = $attempt?->started_at?->getTimestamp() ?? 0;

        // createFromTimestamp menghasilkan zona UTC bawaan Carbon; tanpa zona aplikasi
        // nilai tersimpan bergeser 7 jam terhadap started_at di Asia/Jakarta.
        return Carbon::createFromTimestamp(
            max($minimum, min($detik, $now->getTimestamp())),
            $now->getTimezone()
        );
    }

    /* ------------------------------------------------------------------
     | GET /cbt/api/ping — health check
     ------------------------------------------------------------------ */

    public function ping(Request $request): JsonResponse
    {
        $ok = true;
        $error = null;

        try {
            DB::connection()->getPdo()->query('SELECT 1');
        } catch (\Throwable $e) {
            $ok = false;
            $error = $e->getMessage();
        }

        return response()->json([
            'success' => $ok,
            'pong' => true,
            'time' => Carbon::now()->timestamp,
            'error' => $error,
        ], $ok ? 200 : 500);
    }
}
