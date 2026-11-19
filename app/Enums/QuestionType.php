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
        };
    }

    public function isAutoScored(): bool
    {
        return $this !== self::ESSAY;
    }
}
