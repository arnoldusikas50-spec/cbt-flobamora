<?php

namespace App\Http\Requests\Exam;

use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Rules\PeriodeSelaras;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreExamScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mengunci otomatis tidak punya arti bila pemantauan pelanggaran dimatikan.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('monitor_pelanggaran') && ! $this->boolean('monitor_pelanggaran')) {
            $this->merge(['auto_block_violations' => false]);
        }

        // Update parsial: sebelah kolom periode bisa tidak dikirim, jadi pasangan harus
        // diperiksa terhadap nilai yang benar-benar akan tersimpan.
        $jadwal = $this->route('id') ? ExamSchedule::find($this->route('id')) : null;

        if ($jadwal) {
            foreach (['academic_year_id', 'academic_semester_id'] as $kolom) {
                if (! $this->filled($kolom) && $jadwal->{$kolom}) {
                    $this->merge([$kolom => $jadwal->{$kolom}]);
                }
            }
        }

        if ($this->filled('subject_id') && ! $this->filled('title')) {
            $mapel = Subject::find((int) $this->input('subject_id'));
            if ($mapel) {
                $this->merge(['title' => $mapel->name]);
            }
        }

        // Form hanya mengumpulkan tanggal (Y-m-d); jam pelaksanaan selalu
        // mengikuti rentang jam Pengaturan Sesi. Input yang sudah membawa jam
        // (API/klien lama) dibiarkan apa adanya.
        $rentang = ExamSession::rentangWaktu();
        foreach (['start_time' => $rentang['mulai'], 'end_time' => $rentang['selesai']] as $kolom => $jam) {
            $nilai = $this->input($kolom);
            if (is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) && $this->tanggalValid($nilai)) {
                $this->merge([$kolom => $nilai.' '.$jam]);
            }
        }
    }

    private function tanggalValid(string $tanggal): bool
    {
        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $tanggal));

        return checkdate($bulan, $hari, $tahun);
    }

    public function rules(): array
    {
        return [
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'question_bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras],
            'title' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'min_answer_minutes' => ['nullable', 'integer', 'min:0', 'lte:duration_minutes'],
            'jam_ke' => ['nullable', 'integer', 'min:1', 'max:24'],
            'kkm' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'in:draft,active,closed'],
            'randomize_questions' => ['nullable', 'boolean'],
            'randomize_options' => ['nullable', 'boolean'],
            'show_results' => ['nullable', 'boolean'],
            'monitor_pelanggaran' => ['nullable', 'boolean'],
            'auto_block_violations' => ['nullable', 'boolean'],
            'lockdown_browser' => ['nullable', 'boolean'],
            'disable_copy_paste' => ['nullable', 'boolean'],
            'require_fullscreen' => ['nullable', 'boolean'],
            'require_token' => ['nullable', 'boolean'],
            'token' => ['nullable', 'string', 'max:10'],
            'remedial_max_attempts' => ['nullable', 'integer', 'min:0', 'max:5'],
            'survey_sections' => ['nullable', 'array'],
            'survey_sections.*.question_bank_id' => ['required_with:survey_sections', 'integer', 'exists:question_banks,id'],
            'survey_sections.*.urutan' => ['nullable', 'integer', 'in:0,2,3,4,5'],
            'survey_sections.*.duration_minutes' => ['required_with:survey_sections', 'integer', 'min:1', 'max:180'],
            'survey_sections.*.randomize_questions' => ['nullable', 'boolean'],
            'survey_sections.*.wajib_selesai' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $subjectId = (int) $this->input('subject_id');
                $bankId = (int) $this->input('question_bank_id');
                if ($subjectId > 0 && $bankId > 0) {
                    $bank = QuestionBank::find($bankId);
                    if ($bank && (int) $bank->subject_id !== $subjectId) {
                        $validator->errors()->add('question_bank_id', 'Bank soal yang dipilih tidak sesuai dengan mata pelajaran terpilih.');
                    }
                }

                $sections = $this->input('survey_sections', []);
                if (is_array($sections) && $sections !== []) {
                    $seen = [];
                    foreach ($sections as $idx => $sec) {
                        $secBankId = (int) ($sec['question_bank_id'] ?? 0);
                        if ($secBankId <= 0) {
                            continue;
                        }
                        if ($secBankId === $bankId) {
                            $validator->errors()->add("survey_sections.{$idx}.question_bank_id", 'Bank survei tidak boleh sama dengan bank soal ujian utama.');
                            continue;
                        }
                        if (in_array($secBankId, $seen, true)) {
                            $validator->errors()->add("survey_sections.{$idx}.question_bank_id", 'Bank survei yang sama tidak boleh ditambahkan lebih dari sekali.');
                            continue;
                        }
                        $seen[] = $secBankId;

                        $secBank = QuestionBank::find($secBankId);
                        if ($secBank && ! $secBank->isSurvey()) {
                            $validator->errors()->add("survey_sections.{$idx}.question_bank_id", 'Hanya bank berkategori Survei Karakter atau Sulingjar yang dapat ditautkan sebagai bagian survei.');
                        }
                    }
                }
            },
        ];
    }
}
