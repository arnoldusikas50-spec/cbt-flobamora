<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionBank;

/**
 * Satu sumber kebenaran untuk penomoran butir soal dan deteksi duplikasi konten
 * di dalam satu bank soal.
 *
 * Seluruh jalur tulis (editor AJAX, API tambah butir, impor Word, sinkronisasi
 * Kartu Soal, generator Kartu Soal, dan AI generator) wajib memakai service ini
 * agar tidak ada lagi campuran penomoran per-jenis (1..5) dan global (31..50).
 */
class QuestionNumberingService
{
    /**
     * Normalisasi konten soal untuk perbandingan duplikasi (buang tag HTML & spasi berlebih).
     */
    public function normalizeContent(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return mb_strtolower(trim($text));
    }

    /**
     * Nomor urut global berikutnya pada bank soal.
     */
    public function nextNumber(QuestionBank|int $bank): int
    {
        $bankId = $bank instanceof QuestionBank ? $bank->id : $bank;

        return (int) (Question::where('question_bank_id', $bankId)->max('number') ?? 0) + 1;
    }

    /**
     * Tentukan nomor global yang bebas pakai.
     * Bila $preferred > 0 dan belum dipakai di bank, pakai $preferred.
     * Bila sudah dipakai butir lain (termasuk tipe berbeda), alokasikan nomor bebas berikutnya.
     */
    public function allocateAvailableNumber(QuestionBank|int $bank, ?int $preferred = null): int
    {
        $bankId = $bank instanceof QuestionBank ? $bank->id : $bank;

        if ($preferred !== null && $preferred > 0) {
            $occupied = Question::where('question_bank_id', $bankId)
                ->where('number', $preferred)
                ->exists();

            if (! $occupied) {
                return $preferred;
            }
        }

        $used = Question::where('question_bank_id', $bankId)
            ->pluck('number')
            ->map(fn ($n) => (int) $n)
            ->flip();

        $candidate = ($preferred !== null && $preferred > 0) ? $preferred + 1 : 1;
        while ($used->has($candidate)) {
            $candidate++;
        }

        return $candidate;
    }

    /**
     * Cari butir duplikat berdasarkan konten ternormalisasi pada bank soal.
     * Opsional: batasi ke kelompok jenis soal (bucket) tertentu atau kecualikan ID tertentu.
     */
    public function findDuplicateByContent(
        QuestionBank|int $bank,
        string $content,
        ?QuestionType $type = null,
        ?int $excludeId = null
    ): ?Question {
        $needle = $this->normalizeContent($content);
        if ($needle === '') {
            return null;
        }

        $bankId = $bank instanceof QuestionBank ? $bank->id : $bank;

        $query = Question::where('question_bank_id', $bankId);
        if ($type !== null) {
            $query->whereIn('question_type', $this->bucketTypes($type));
        }
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get(['id', 'number', 'question_type', 'content'])
            ->first(fn (Question $q) => $this->normalizeContent((string) $q->content) === $needle);
    }

    /**
     * Variasi dedup yang membedakan TP: dua butir berisi sama untuk TP berbeda
     * adalah dua butir yang sah, bukan duplikat. TP kosong dianggap satu kelompok
     * tersendiri.
     */
    public function findDuplicateByContentAndTp(
        QuestionBank|int $bank,
        string $content,
        ?QuestionType $type = null,
        ?int $tujuanId = null,
        ?int $excludeId = null
    ): ?Question {
        $needle = $this->normalizeContent($content);
        if ($needle === '') {
            return null;
        }

        $bankId = $bank instanceof QuestionBank ? $bank->id : $bank;

        $query = Question::where('question_bank_id', $bankId);
        if ($type !== null) {
            $query->whereIn('question_type', $this->bucketTypes($type));
        }
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get(['id', 'number', 'question_type', 'content', 'tujuan_pembelajaran_id'])
            ->first(fn (Question $q) => $this->normalizeContent((string) $q->content) === $needle
                && (int) ($q->tujuan_pembelajaran_id ?? 0) === (int) ($tujuanId ?? 0));
    }

    /**
     * Kelompokkan tipe soal yang berbagi satu bucket kuota (pgk & pgkk).
     *
     * @return list<string>
     */
    public function bucketTypes(QuestionType|string $type): array
    {
        $val = $type instanceof QuestionType ? $type->value : strtolower(trim($type));

        return in_array($val, ['pgk', 'pgkk'], true) ? ['pgk', 'pgkk'] : [$val];
    }
}
