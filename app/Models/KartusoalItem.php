<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KartusoalItem extends Model
{
    use HasFactory;

    protected $table = 'cbt_kartu_soal_item';

    protected $fillable = [
        'kartu_soal_id',
        'bank_id',
        'soal_id',
        'question_type',
        'tujuan_pembelajaran_id',
        'nomor',
        'materi',
        'indikator_soal',
        'level_kognitif',
        'tingkat_kesulitan',
        'estimated_minutes',
        'catatan',
        'butir_soal',
        'opsi_json',
        'jawaban_benar_json',
        'pembahasan',
    ];

    protected $casts = [
        'nomor' => 'integer',
        'bank_id' => 'integer',
        'soal_id' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
        'indikator_soal_id' => 'integer',
        'tingkat_kesulitan' => 'integer',
        'estimated_minutes' => 'integer',
        'opsi_json' => 'array',
        'jawaban_benar_json' => 'array',
    ];

    protected static function booted(): void
    {
        // Dual-write fase 6: setiap simpan item menyelesaikan ulang tautan
        // entitas indikator dari (tujuan TP, teks indikator_soal). Kolom teks
        // tetap kontrak baca; indikator_soal_id adalah jalur entity paralel.
        static::saving(function (KartusoalItem $item): void {
            $item->indikator_soal_id = IndikatorSoal::untukItem(
                $item->tujuan_pembelajaran_id !== null ? (int) $item->tujuan_pembelajaran_id : null,
                $item->indikator_soal,
                ['level_kognitif' => $item->level_kognitif]
            )?->id;
        });
    }

    public function kartuSoal(): BelongsTo
    {
        return $this->belongsTo(Kartusoal::class, 'kartu_soal_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'bank_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'soal_id');
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        // Tanpa global scope: baris master CP harus tetap resolve (541 rujukan
        // existing menunjuk master, lihat docs/ANALISIS_REKOMENDASI_MODUL_TP.md §4 F2).
        return $this->belongsTo(CapaianPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    /** Entitas indikator (fase 6); null untuk item ber-rujukan master CP. */
    public function indikator(): BelongsTo
    {
        return $this->belongsTo(IndikatorSoal::class, 'indikator_soal_id');
    }

    public function getResolvedQuestionTypeAttribute(): string
    {
        $raw = $this->question_type ?: $this->soal?->question_type?->value;

        return is_string($raw) && $raw !== '' ? $raw : 'pg';
    }

    /**
     * Butir soal efektif: kolom kisi-kisi menutupi soal yang ditautkan, dan kolom kisi-kisi
     * yang kosong diisi dari soal tersebut — mengikuti CI4 generateBankFromKartu.
     */
    public function asQuestion(): ?Question
    {
        $source = $this->soal;

        $content = $this->blueprintContent();
        $options = $this->blueprintOptions();
        $answerKey = $this->blueprintAnswerKey();

        if (! $source && $content === '' && $options === [] && $answerKey === []) {
            return null;
        }

        $question = new Question([
            'question_type' => QuestionType::fromLegacy($this->resolved_question_type) ?? $source?->question_type,
            'number' => $source?->number,
            'content' => $content !== '' ? $content : (string) $source?->content,
            'audio_file' => $source?->audio_file,
            'options' => $options !== [] ? $options : ($source?->options ?? []),
            'answer_key' => $answerKey !== [] ? $answerKey : ($source?->answer_key ?? []),
            'weight' => $source?->weight,
            'difficulty' => $this->tingkat_kesulitan ?: $source?->difficulty,
            'bloom_level' => $this->level_kognitif ?: $source?->bloom_level,
            'competency_target' => $this->indikator_soal ?: $source?->competency_target,
            'tujuan_pembelajaran_id' => $this->tujuan_pembelajaran_id ?: $source?->tujuan_pembelajaran_id,
        ]);

        return $source
            ? $question->forceFill(['id' => $source->id, 'question_bank_id' => $source->question_bank_id])
            : $question;
    }

    public function hasOwnContent(): bool
    {
        return $this->blueprintContent() !== '';
    }

    private function blueprintContent(): string
    {
        $raw = (string) $this->butir_soal;

        return trim(strip_tags($raw)) === '' ? '' : $raw;
    }

    /**
     * opsi_json menerima bentuk CI4: daftar ['text' => ..], daftar skalar, atau map huruf => teks.
     */
    private function blueprintOptions(): array
    {
        $raw = $this->opsi_json;

        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $isList = array_is_list($raw);
        $options = [];

        foreach ($raw as $key => $value) {
            if (is_array($value)) {
                $value = (string) ($value['text'] ?? $value['value'] ?? $value['label'] ?? '');
            }

            $text = trim((string) $value);

            if ($text === '') {
                continue;
            }

            $label = $isList ? chr(65 + count($options)) : strtoupper(trim((string) $key));
            $options[$label !== '' ? $label : chr(65 + count($options))] = $value;
        }

        return $options;
    }

    /**
     * jawaban_benar_json menerima bentuk CI4: {"raw": X}, huruf tunggal, atau daftar jawaban.
     */
    private function blueprintAnswerKey(): array
    {
        $raw = $this->jawaban_benar_json;

        if (is_array($raw) && array_key_exists('raw', $raw)) {
            $raw = $raw['raw'];
        }

        if ($raw === null) {
            return [];
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : $raw;
        }

        $values = is_array($raw) ? array_values($raw) : [$raw];
        $keys = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                $value = $value['text'] ?? $value['value'] ?? '';
            }

            $text = trim((string) $value);

            if ($text === '') {
                continue;
            }

            $keys[] = preg_match('/^[a-eA-E]$/', $text) === 1 ? strtoupper($text) : $text;
        }

        return $keys;
    }
}
