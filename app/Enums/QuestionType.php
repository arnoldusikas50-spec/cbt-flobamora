<?php

namespace App\Enums;

enum QuestionType: string
{
    case SINGLE_CHOICE = 'pg';
    case MULTIPLE_CHOICE = 'pgk';
    case TRUE_FALSE_MATRIX = 'pgkk';
    case MATCHING = 'jodohkan';
    case SHORT_ANSWER = 'isian';
    case ESSAY = 'esai';
    case LIKERT = 'likert';
    case FREKUENSI = 'frekuensi';
    case KONDISI = 'kondisi';
    case YA_TIDAK = 'ya_tidak';

    /**
     * Map legacy CI3/CI4 numeric types to enum.
     */
    public static function fromLegacy(int|string|null $legacyType): ?self
    {
        if ($legacyType === null) {
            return null;
        }

        $raw = strtolower(trim((string) $legacyType));
        if ($raw === '') {
            return null;
        }

        return match ($raw) {
            '1', 'pg' => self::SINGLE_CHOICE,
            '2', 'pgk' => self::MULTIPLE_CHOICE,
            'pgkk' => self::TRUE_FALSE_MATRIX,
            '3', 'jodohkan' => self::MATCHING,
            '4', 'isian' => self::SHORT_ANSWER,
            '5', 'esai' => self::ESSAY,
            '6', 'likert' => self::LIKERT,
            '7', 'frekuensi' => self::FREKUENSI,
            '8', 'kondisi' => self::KONDISI,
            '9', 'ya_tidak', 'yatidak' => self::YA_TIDAK,
            default => null,
        };
    }

    /**
     * Legacy ID corresponding to CI4 cbt_soal.jenis.
     */
    public function toLegacyId(): int
    {
        return match ($this) {
            self::SINGLE_CHOICE => 1,
            self::MULTIPLE_CHOICE => 2,
            self::MATCHING => 3,
            self::SHORT_ANSWER => 4,
            self::ESSAY => 5,
            self::TRUE_FALSE_MATRIX => 2, // mapped under pgk in legacy schema
            self::LIKERT => 6,
            self::FREKUENSI => 7,
            self::KONDISI => 8,
            self::YA_TIDAK => 9,
        };
    }

    public function isSurvey(): bool
    {
        return in_array($this, [
            self::LIKERT,
            self::FREKUENSI,
            self::KONDISI,
            self::YA_TIDAK,
        ], true);
    }

    public function isCognitive(): bool
    {
        return ! $this->isSurvey();
    }

    public function isAutoScored(): bool
    {
        return ! $this->isSurvey() && $this !== self::ESSAY;
    }

    public function label(): string
    {
        return match ($this) {
            self::SINGLE_CHOICE => 'Pilihan Ganda',
            self::MULTIPLE_CHOICE => 'PG Kompleks',
            self::TRUE_FALSE_MATRIX => 'Benar / Salah',
            self::MATCHING => 'Menjodohkan',
            self::SHORT_ANSWER => 'Isian Singkat',
            self::ESSAY => 'Esai / Uraian',
            self::LIKERT => 'Skala Likert',
            self::FREKUENSI => 'Skala Frekuensi',
            self::KONDISI => 'Pilihan Kondisi',
            self::YA_TIDAK => 'Ya / Tidak',
        };
    }

    /**
     * @return list<self>
     */
    public static function surveyTypes(): array
    {
        return [
            self::LIKERT,
            self::FREKUENSI,
            self::KONDISI,
            self::YA_TIDAK,
        ];
    }
}
