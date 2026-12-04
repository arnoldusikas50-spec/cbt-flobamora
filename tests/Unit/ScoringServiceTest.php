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

test('numberline menolak jawaban kosong dan non-numerik', function () {
    // Dulu jawaban kosong lolos ke cabang interaktif dan di-cast 0.0 — soal
    // dengan correct_value 0 menilai kosong sebagai benar.
    $data = ['correct_value' => 0, 'tolerance' => 0];

    foreach ([null, '', [], ['value' => null], 'bukan angka'] as $kosong) {
        $result = $this->scoring->skorSoal('isian', $kosong, null, 'numberline', $data);
        expect($result['skor'])->toBe(0.0)
            ->and($result['is_correct'])->toBeFalse();
    }

    // Jawaban "0" yang sah tetap dinilai benar.
    $result = $this->scoring->skorSoal('isian', '0', null, 'numberline', $data);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();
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

test('PGK mengabaikan pilihan duplikat', function () {
    $kunci = json_encode(['A', 'B']);

    // Dulu ["A","A"] dihitung 2 benar -> skor 1.0. Sekarang dedupe: 1 benar,
    // 0 salah -> (1-0)/2 = 0.5.
    $result = $this->scoring->skorSoal('pgk', json_encode(['A', 'A']), $kunci);
    expect($result['skor'])->toBe(0.5)
        ->and($result['is_correct'])->toBeFalse();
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

test('evaluates Esai — input siswa tidak pernah diskor otomatis', function () {
    // Dulu jawaban numerik langsung dinilai ("85" -> 0.85) — celah self-grading.
    // Kini esai hanya cocok bila sama persis dengan kunci; koreksi resmi
    // dilakukan guru lewat ExamGradeController (manually_graded).
    foreach (['85', '100', '60'] as $inputSiswa) {
        $result = $this->scoring->skorSoal('esai', $inputSiswa, null);
        expect($result['skor'])->toBe(0.0)
            ->and($result['is_correct'])->toBeFalse();
    }

    // Jawaban yang persis sama dengan kunci tetap bernilai penuh.
    $result = $this->scoring->skorSoal('esai', 'jawaban lengkap', 'Jawaban lengkap');
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();
});

test('PGKK mengikuti huruf opsi non-berurutan saat opsi diberikan', function () {
    // Opsi tersimpan dengan huruf A, B, D (C kosong). Kunci posisional lama
    // ['B','S','B'] harus menempel ke A, B, D — bukan A, B, C.
    $opsi = ['A' => 'Pernyataan 1', 'B' => 'Pernyataan 2', 'D' => 'Pernyataan 3'];
    $kunci = json_encode(['B', 'S', 'B']); // A=B, B=S, D=B

    $jawabBenar = json_encode(['A' => 'B', 'B' => 'S', 'D' => 'B']);
    $result = $this->scoring->skorSoal('pgkk', $jawabBenar, $kunci, null, null, $opsi);
    expect($result['skor'])->toBe(1.0)
        ->and($result['is_correct'])->toBeTrue();

    // Tanpa $opsi, fallback lama menganggap posisi 3 = huruf C — jawaban 'D'
    // tidak pernah cocok.
    $result = $this->scoring->skorSoal('pgkk', $jawabBenar, $kunci);
    expect($result['skor'])->toBe(0.6667);
});
