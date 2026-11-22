<?php

use App\Enums\QuestionType;
use App\Services\ScoringService;

beforeEach(function () {
    $this->scoring = new ScoringService;
});

test('evaluates PG (Single Choice) correctly', function () {
    // Exact match
    $result = $this->scoring->skorSoal('pg', 'A', 'A');
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    // Case insensitive & whitespace trimmed
    $result = $this->scoring->skorSoal(QuestionType::SINGLE_CHOICE, ' b ', 'B');
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    // Wrong answer
    $result = $this->scoring->skorSoal('pg', 'C', 'A');
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();

    // Empty answer
    $result = $this->scoring->skorSoal('pg', '', 'A');
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates hotspot (interaktif) correctly', function () {
    $data = ['correct_region' => 'r2'];

    $result = $this->scoring->skorSoal('pg', 'r2', null, 'hotspot', $data);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('pg', 'r1', null, 'hotspot', $data);
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates number line (interaktif) correctly', function () {
    $data = ['correct_value' => 5, 'tolerance' => 0.5];

    $result = $this->scoring->skorSoal('isian', '5', null, 'numberline', $data);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('isian', '4.6', null, 'numberline', $data);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('isian', '7', null, 'numberline', $data);
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates PGK (Multiple Choice with penalty) correctly', function () {
    $kunci = json_encode(['A', 'C']);

    // Both correct
    $result = $this->scoring->skorSoal('pgk', json_encode(['A', 'C']), $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    // Partial: only 1 correct, no wrong
    $result = $this->scoring->skorSoal('pgk', json_encode(['A']), $kunci);
    expect($result['skor'])->toBe(0.5)
        ->and($result['is_correct'])->toBeFalse();

    // 1 correct, 1 wrong: score should be max(0, (1 - 1)/2) = 0
    $result = $this->scoring->skorSoal('pgk', json_encode(['A', 'B']), $kunci);
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();

    // Works with legacy numeric type 2
    $result = $this->scoring->skorSoal(2, json_encode(['A', 'C']), $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();
});

test('evaluates PGKK (True/False Matrix) correctly', function () {
    $kunci = json_encode(['A' => 'B', 'B' => 'S', 'C' => 'B']);

    // All correct (using true/false values in answer)
    $jawab = json_encode(['A' => true, 'B' => false, 'C' => 'benar']);
    $result = $this->scoring->skorSoal('pgkk', $jawab, $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    // Partial correct (2 out of 3)
    $jawabPartial = json_encode(['A' => 'B', 'B' => 'B', 'C' => 'B']);
    $result = $this->scoring->skorSoal('pgkk', $jawabPartial, $kunci);
    expect($result['skor'])->toBe(0.6667)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates Isian Singkat (Short Answer) with multiple alternatives and normalization', function () {
    // Key has alternatives separated by '|'
    $kunci = 'Soekarno | Ir. Soekarno | Bung Karno';

    $result = $this->scoring->skorSoal('isian', 'soekarno', $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('isian', 'Ir. Soekarno.', $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('isian', 'BUNG KARNO', $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('isian', 'Hatta', $kunci);
    expect($result['skor'])->toBe(0.0)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates Jodohkan (Matching) correctly', function () {
    $kunci = json_encode([
        ['left' => 'Indonesia', 'right' => 'Jakarta'],
        ['left' => 'Jepang', 'right' => 'Tokyo'],
    ]);

    $jawab = json_encode([
        ['left' => 'Indonesia', 'right' => 'Jakarta'],
        ['left' => 'Jepang', 'right' => 'Tokyo'],
    ]);

    $result = $this->scoring->skorSoal('jodohkan', $jawab, $kunci);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    $jawabPartial = json_encode([
        ['left' => 'Indonesia', 'right' => 'Jakarta'],
        ['left' => 'Jepang', 'right' => 'Kyoto'],
    ]);

    $result = $this->scoring->skorSoal('jodohkan', $jawabPartial, $kunci);
    expect($result['skor'])->toBe(0.5)
        ->and($result['is_correct'])->toBeFalse();
});

test('evaluates Esai (Manual / Numeric grading)', function () {
    // Numeric value from teacher grading (e.g. 85 / 100)
    $result = $this->scoring->skorSoal('esai', '85', null);
    expect($result['skor'])->toBe(0.85)
        ->and($result['is_correct'])->toBeTrue();

    $result = $this->scoring->skorSoal('esai', '60', null);
    expect($result['skor'])->toBe(0.60)
        ->and($result['is_correct'])->toBeFalse();
});
