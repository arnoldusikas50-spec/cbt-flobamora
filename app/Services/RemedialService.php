<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Question;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * RemedialService — Alur remedial peserta (FR-EX-05).
 *
 * Port 5 endpoint CI4: Frontend\Cbt::{
 *   cekRemedial, mulaiRemedial, getSoalRemedial,
 *   saveJawabanRemedial, selesaiRemedial
 * }
 *
 * Semantik CI4 yang dipertahankan:
 * - Remedial memakai attempt yang sama (tanpa tabel/peserta baru).
 * - Hanya jawaban yang SALAH (atau kosong) boleh diubah; jawaban benar terkunci.
 * - Timer dihitung server seakar pemulai remediaal di-reset (dianggap +60 dtk toleransi).
 * - Batas percobaan per jadwal (remedial_max_attempts; 0 = remedial tidak diizinkan).
 * - Setelah selesai, nilai dihitung ulang penuh (paritas calculateScore + enqueue).
 */
class RemedialService
{
    public function __construct(protected ScoringRecalculator $recalculator) {}

    /**
     * Elmas remediaal: PARITAS cekRemedial — status kelayakan & sisa re-percobaan.
     *
     * @return array{
     *   attempt: ExamAttempt|null, eligible: bool, nilai: ?float, kkm: float,
     *   total_soal: int, jumlah_benar: int, jumlah_salah: int,
     *   max_remedial: int, remedial_attempt: int, sisa_remedial: ?int,
     *   remedial_exhausted: bool, remedial_open: bool, message: string
     * }
     */
    public function check(ExamSchedule $schedule, ExamAttempt $attempt): array
    {
        $kkm = $schedule->kkmEfektif();
        $max = (int) $schedule->remedial_max_attempts;
        $attemptCount = (int) ($attempt->remedial_attempts ?? 0);

        $result = ExamResult::where([
            'student_id' => $attempt->student_id,
            'exam_schedule_id' => $schedule->id,
        ])->first();

        $nilai = $result ? (float) $result->final_score : null;
        // Lingkup yang sama dengan agregasi nilai: baris di luar butir tugas attempt
        // tidak boleh dihitung sebagai "benar" di layar kelayakan remedial.
        $totalAnswers = $attempt->jawabanDinilai();

        $totalSoal = $attempt->jumlahButir();
        $benar = $totalAnswers->where('is_correct', true)->count();
        $salah = $totalSoal > 0 ? max(0, $totalSoal - $benar) : $totalAnswers->where('is_correct', false)->count();

        $exhausted = $max > 0 && $attemptCount >= $max;
        $eligible = $result !== null
            && $attempt->status === 'completed'
            && ! $attempt->isRemedialOpen()
            && $max > 0
            && ! $exhausted
            && $nilai !== null
            && $nilai < $kkm;

        $message = match (true) {
            $schedule->remedial_max_attempts === 0 => 'Remedial tidak tersedia untuk jadwal ini.',
            $attempt->isRemedialOpen() => 'Sesi remedial Anda sedang berjalan.',
            $result === null => 'Nilai ujian belum tersedia.',
            $attempt->status !== 'completed' => 'Selesaikan ujian terlebih dahulu.',
            $exhausted => sprintf('Batas maksimal remedial (%dx) telah tercapai.', $max),
            $nilai >= $kkm => sprintf('Nilai Anda sudah memenuhi KKM (%s).', number_format($kkm, 0)),
            default => 'Anda dapat mengikuti remedial untuk memperbaiki jawaban yang salah.',
        };

        return [
            'attempt' => $attempt,
            'eligible' => $eligible,
            'nilai' => $nilai,
            'kkm' => $kkm,
            'total_soal' => $totalSoal,
            'jumlah_benar' => $benar,
            'jumlah_salah' => $salah,
            'max_remedial' => $max,
            'remedial_attempt' => $attemptCount,
            'sisa_remedial' => $max > 0 ? max(0, $max - $attemptCount) : null,
            'remedial_exhausted' => $exhausted,
            'remedial_open' => $attempt->isRemedialOpen(),
            'message' => $message,
        ];
    }

    /**
     * Mulai sesi remedial (paritas startRemedial): validasi kelayakan,
     * reset basis waktu, inkrement penghitung, beri jejak audit.
     *
     * @return array{attempt: ExamAttempt, remedial_attempt: int, sisa_remedial: ?int}
     */
    public function start(ExamAttempt $attempt): array
    {
        $schedule = $attempt->examSchedule()->firstOrFail();
        $info = $this->check($schedule, $attempt);

        if ($info['remedial_open']) {
            throw new \InvalidArgumentException('Sesi remedial sudah berjalan.');
        }

        if (! $info['eligible']) {
            throw new \InvalidArgumentException($info['message']);
        }

        DB::transaction(function () use ($attempt) {
            $attempt->forceFill([
                'remedial_attempts' => $attempt->remedial_attempts + 1,
                'remedial_started_at' => Carbon::now(),
                'remedial_ended_at' => null,
            ])->save();

            ExamActivityLog::create([
                'exam_attempt_id' => $attempt->id,
                'student_id' => $attempt->student_id,
                'event_type' => 'REMEDIAL_STARTED',
                'payload' => [
                    'exam_schedule_id' => $attempt->exam_schedule_id,
                    'remedial_attempt' => $attempt->remedial_attempts,
                ],
                'occurred_at' => Carbon::now(),
            ]);
        });

        $max = (int) $schedule->remedial_max_attempts;

        return [
            'attempt' => $attempt,
            'remedial_attempt' => $attempt->remedial_attempts,
            'sisa_remedial' => $max > 0 ? max(0, $max - $attempt->remedial_attempts) : null,
        ];
    }

    /**
     * Daftar butir dan status benar/salah untuk tampilan remedial
     * (paritas getSoalRemedial). Tanpa kunci jawaban.
     *
     * @return array{
     *   questions: array<int, array{id: int, number: int, type: ?string, content: string,
     *     is_saved: bool, is_correct: bool, editable: bool}>,
     *   total: int, total_salah: int, total_benar: int, remaining_seconds: int
     * }
     */
    public function soalDenganStatus(ExamAttempt $attempt): array
    {
        $schedule = $attempt->examSchedule;

        $answers = $attempt->answers()->get()->keyBy('question_id');

        // CI4 membatasi daftar ini pada bank bertanda tampil
        // (CbtSiswaModel::getSoalDenganStatus: WHERE bank_id AND tampilkan='1').
        // Port ini punya seed per attempt, jadi basisnya butir tugas attempt:
        // butir cadangan tidak boleh muncul apalagi bisa dijawab.
        $butir = $attempt->idButir();

        $questions = $butir === []
            ? collect()
            : Question::whereIn('id', $butir)->with('parent')->orderBy('number')->get();

        $items = [];
        $benar = 0;
        foreach ($questions as $question) {
            $answer = $answers->get($question->id);
            $isCorrect = (bool) ($answer?->is_correct ?? false);

            if ($isCorrect) {
                $benar++;
            }

            $menjodohkan = $question->question_type === QuestionType::MATCHING
                ? $question->tampilanMenjodohkan(
                    (bool) $schedule?->randomize_options,
                    $attempt->id.'-'.$question->id,
                    $answer?->answer
                )
                : null;

            $pgkk = $question->adalahBenarSalah()
                ? $question->tampilanBenarSalah($answer?->answer)
                : null;

            // PG/PGK memakai huruf opsi acak yang sama dengan layar ujian;
            // jawaban tersimpan (kanonik) diterjemahkan ke huruf tampilan.
            $opsiTampil = null;
            $savedTampil = $answer?->answer;
            $benihOpsi = $attempt->id.'-'.$question->id;

            $interactionType = $question->interaction_type ?: $question->parent?->interaction_type;

            if (! $menjodohkan && ! $pgkk
                && (bool) $schedule?->randomize_options
                && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
                && ! in_array($interactionType, ['hotspot', 'numberline'], true)) {
                $opsiTampil = PengacakOpsi::opsiTampil($question->options, $benihOpsi);
                if ($opsiTampil !== null) {
                    $savedTampil = PengacakOpsi::keTampilan($savedTampil, $question->options, $benihOpsi);
                }
            }

            $isTeks = in_array($question->question_type, [QuestionType::SHORT_ANSWER, QuestionType::ESSAY], true);
            $opsiRemedial = ($menjodohkan || $pgkk || $isTeks) ? null : ($opsiTampil ?? $question->options);
            if (is_array($opsiRemedial) && $opsiRemedial === []) {
                $opsiRemedial = null;
            }

            $items[] = [
                'id' => $question->id,
                'number' => $question->number,
                'type' => $question->question_type?->value,
                'content' => $question->content,
                // Opsi tampilan pilihan (hanya teks) — kunci jawaban TIDAK pernah ikut (PRD 9.3)
                'options' => $opsiRemedial,
                'menjodohkan' => $menjodohkan,
                'pgkk' => $pgkk,
                'is_saved' => $answer !== null,
                'is_correct' => $isCorrect,
                'editable' => ! $isCorrect, // hanya salah/kosong yang boleh diubah
                'saved_answer' => $savedTampil,
            ];
        }

        return [
            'questions' => $items,
            'total' => $items !== [] ? count($items) : 0,
            'total_salah' => ($items !== [] ? count($items) : 0) - $benar,
            'total_benar' => $benar,
            'remaining_seconds' => $attempt->getRemedialRemainingSeconds(),
        ];
    }

    /**
     * Simpan kepastian jawaban remedial (paritas saveJawabanRemedial):
     * - hanya bila sesi remedial masih terbuka & belum tepat waktu habis,
     * - tidak boleh mengubah soal yang nilai is_correct = benar (sebelum terindikasi perpemagenan),
     * - upsert atomik di exam_answers.
     * Skor/is_correct baru dihitung ulang saat remedial selesai (paritas calculateScore).
     *
     * @return array{question_id: int, remaining_seconds: int}
     */
    public function simpanJawaban(ExamAttempt $attempt, int $questionId, mixed $answer, ?string $ipAddress = null): array
    {
        if (! $attempt->isRemedialOpen()) {
            throw new \InvalidArgumentException('Sesi remedial tidak aktif untuk jadwal ini.');
        }

        // Server-side timer (FR-DL-02): waktu ditentukan server.
        if ($attempt->isRemedialExpired()) {
            $this->finalisasiWaktuHabis($attempt);

            throw new \InvalidArgumentException('Waktu remedial telah habis.');
        }

        if (! $attempt->adakahButir($questionId)) {
            throw new \InvalidArgumentException('Butir soal ini bukan bagian ujian Anda.');
        }

        // Jawaban PG/PGK remedial datang sebagai huruf tampilan — petakan ke
        // huruf kanonik sebelum disimpan (skor dihitung ulang saat selesai).
        $question = Question::with('parent')->find($questionId);
        $interactionType = $question?->interaction_type ?: $question?->parent?->interaction_type;

        if ($question
            && $attempt->examSchedule?->randomize_options
            && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
            && ! in_array($interactionType, ['hotspot', 'numberline'], true)) {
            $answer = PengacakOpsi::keKanonik($answer, $question->options, $attempt->id.'-'.$question->id);
        }

        if (strlen((string) json_encode($answer)) > 65536) {
            throw new \InvalidArgumentException('Ukuran jawaban melebihi batas maksimum.');
        }

        $row = $attempt->answers()->where('question_id', $questionId)->first();

        // Soal yang sebelumnya benar terkunci (paritas validasi CI4)
        if ($row?->is_correct) {
            throw new \InvalidArgumentException('Soal ini sudah dijawab dengan benar dan tidak dapat diubah.');
        }

        DB::transaction(function () use ($attempt, $questionId, $answer, $ipAddress, $row) {
            ExamActivityLog::create([
                'exam_attempt_id' => $attempt->id,
                'student_id' => $attempt->student_id,
                'event_type' => 'REMEDIAL_ANSWER_SAVED',
                'payload' => ['question_id' => $questionId],
                'ip_address' => $ipAddress,
                'occurred_at' => Carbon::now(),
            ]);

            $normalized = is_array($answer) ? json_encode($answer) : $answer;

            $attempt->answers()->updateOrCreate(
                ['question_id' => $questionId],
                [
                    'answer' => $normalized,
                    'answered_at' => Carbon::now(),
                ] + ($row ? [] : ['revision_version' => 1, 'is_doubtful' => false])
            );
        });

        return [
            'question_id' => $questionId,
            'remaining_seconds' => $attempt->fresh()->getRemedialRemainingSeconds(),
        ];
    }

    /**
     * Selesai remedial (paritas selesaiRemedial): tutup sesi, hitung ulang nilai penuh.
     *
     * @return array{result: ExamResult, nilai_akhir: ?float}
     */
    public function selesai(ExamAttempt $attempt): array
    {
        if (! $attempt->isRemedialOpen()) {
            throw new \InvalidArgumentException('Sesi remedial tidak aktif untuk jadwal ini.');
        }

        $attempt->remedial_ended_at = Carbon::now();
        $attempt->save();

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => 'REMEDIAL_FINISHED',
            'payload' => ['exam_schedule_id' => $attempt->exam_schedule_id],
            'occurred_at' => Carbon::now(),
        ]);

        // Hitung ulang penuh: jawaban baru (salah lama yang diperbaiki) dievaluasi terhadap kunci
        $attempt->refresh();
        $result = $this->recalculator->recalculateAttempt($attempt);

        return [
            'result' => $result,
            'nilai_akhir' => $attempt->examSchedule?->show_results ? (float) $result->final_score : null,
        ];
    }

    /**
     * Finalisasi paksa saat waktu remedial habis (server timer) — idempoten.
     */
    protected function finalisasiWaktuHabis(ExamAttempt $attempt): void
    {
        if (! $attempt->isRemedialOpen()) {
            return;
        }

        DB::transaction(function () use ($attempt) {
            $attempt->remedial_ended_at = Carbon::now();
            $attempt->save();

            ExamActivityLog::create([
                'exam_attempt_id' => $attempt->id,
                'student_id' => $attempt->student_id,
                'event_type' => 'REMEDIAL_AUTO_CLOSED',
                'payload' => ['reason' => 'Waktu remedial habis; ditutup otomatis oleh server.'],
                'occurred_at' => Carbon::now(),
            ]);
        });
    }
}
