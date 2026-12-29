<?php

namespace App\Actions\Exam;

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\PengacakOpsi;
use App\Services\ScoringService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SimpanJawabanAction
{
    protected ScoringService $scoring;

    public function __construct(ScoringService $scoring)
    {
        $this->scoring = $scoring;
    }

    /**
     * Save/update student answer atomically with idempotency.
     */
    public function execute(
        ExamAttempt $attempt,
        int $questionId,
        mixed $rawAnswer,
        ?bool $isDoubtful = null
    ): ExamAnswer {
        // 1. Verify attempt status
        if ($attempt->status !== 'in_progress') {
            throw new InvalidArgumentException('Sesi ujian tidak aktif.');
        }

        $activeSection = null;
        if ($attempt->isMultiSection()) {
            $activeSection = $attempt->activeSection();
            if ($activeSection && $activeSection->isExpired()) {
                (new SelesaiBagianAction)->execute($attempt, $activeSection);
                throw new InvalidArgumentException('Waktu pengerjaan bagian ini telah habis dan otomatis beralih ke bagian berikutnya.');
            }
        } elseif ($attempt->isExpired()) {
            // Finalisasi idempoten (paritas AutoCloseExpiredExams): attempt ditutup
            // sekaligus dinilai, agar tidak ada status 'completed' tanpa ExamResult.
            (new SelesaiUjianAction)->execute($attempt);
            throw new InvalidArgumentException('Waktu pengerjaan ujian telah habis.');
        }

        // 2. Hanya butir tugas attempt ini yang boleh dijawab. Jalur baca sudah menolak,
        //    tapi agregasi nilai menjumlahkan SEMUA baris jawaban — tanpa penjaga ini,
        //    POST ke butir cadangan (tampilkan = 0) atau butir bank lain ikut bernilai.
        if (! $attempt->adakahButir($questionId)) {
            throw new InvalidArgumentException('Butir soal ini bukan bagian ujian Anda.');
        }

        // Pada jadwal multi-bagian, siswa hanya boleh mengirim jawaban untuk butir
        // milik bagian yang sedang aktif (mencegah loncatan/manipulasi lintas bagian).
        if ($activeSection !== null && ! in_array($questionId, $activeSection->idButir(), true)) {
            throw new InvalidArgumentException('Butir soal ini bukan bagian yang sedang aktif Anda kerjakan.');
        }

        // 3. Load question & evaluate score immediately
        $question = Question::with('parent')->findOrFail($questionId);

        $interactionType = $question->interaction_type ?: $question->parent?->interaction_type;

        // Opsi PG/PGK ditampilkan dengan huruf acak per (attempt, soal); jawaban
        // masuk memakai huruf tampilan dan harus dipetakan balik ke huruf kanonik
        // sebelum diskor dan disimpan.
        if ($attempt->examSchedule?->randomize_options
            && in_array($question->question_type, [QuestionType::SINGLE_CHOICE, QuestionType::MULTIPLE_CHOICE], true)
            && ! in_array($interactionType, ['hotspot', 'numberline'], true)) {
            $rawAnswer = PengacakOpsi::keKanonik($rawAnswer, $question->options, $attempt->id.'-'.$question->id);
        }

        $evalResult = $this->scoring->skorSoal(
            $question->question_type,
            $rawAnswer,
            $question->answer_key,
            $interactionType,
            $question->interaction_data ?: $question->parent?->interaction_data,
            $question->options
        );

        $answerData = is_array($rawAnswer) ? $rawAnswer : (is_string($rawAnswer) ? trim($rawAnswer) : $rawAnswer);

        // Batasi ukuran payload — field `answer` tidak tervalidasi bentuknya,
        // jadi string/array raksasa bisa membengkakkan exam_answers.answer.
        if (strlen((string) json_encode($answerData)) > 65536) {
            throw new InvalidArgumentException('Ukuran jawaban melebihi batas maksimum.');
        }

        // 4. Atomic database upsert
        return DB::transaction(function () use ($attempt, $question, $answerData, $evalResult, $isDoubtful) {
            $answer = ExamAnswer::firstOrNew([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ]);

            // Bentuk jawaban mengikuti jalur lain (API klien & remedial menyimpan apa
            // adanya): scalar untuk PG/isian, array untuk pgk, map untuk pgkk/jodohkan.
            $answer->answer = $answerData;
            $answer->score = $evalResult['skor'];
            $answer->is_correct = $evalResult['is_correct'];
            if ($isDoubtful !== null) {
                $answer->is_doubtful = $isDoubtful;
            }
            $answer->revision_version = ($answer->revision_version ?? 0) + 1;
            $answer->answered_at = Carbon::now();
            $answer->save();

            return $answer;
        });
    }
}
