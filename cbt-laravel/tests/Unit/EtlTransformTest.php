<?php

use App\Console\Commands\MigrateLegacyCbtData;
use App\Enums\QuestionType;
use App\Services\ScoringService;

test('transforms legacy question row into structured format', function () {
    $command = new MigrateLegacyCbtData(new ScoringService);

    $legacyRow = [
        'bank_id' => 10,
        'nomor_soal' => 1,
        'jenis' => 1,
        'soal' => '<p>Siapa presiden pertama RI?</p>',
        'opsi_a' => 'Soekarno',
        'opsi_b' => 'Hatta',
        'opsi_c' => 'Habibie',
        'opsi_d' => 'Gus Dur',
        'opsi_e' => 'Jokowi',
        'jawaban' => 'a',
    ];

    $transformed = $command->transformQuestion($legacyRow);

    expect($transformed['question_bank_id'])->toBe(10)
        ->and($transformed['question_type'])->toBe(QuestionType::SINGLE_CHOICE->value)
        ->and($transformed['number'])->toBe(1)
        ->and($transformed['options']['A'])->toBe('Soekarno')
        ->and($transformed['answer_key'])->toBe('A');
});

test('transforms legacy multi-answer short answer into array', function () {
    $command = new MigrateLegacyCbtData(new ScoringService);

    $legacyRow = [
        'bank_id' => 12,
        'nomor_soal' => 5,
        'jenis' => 4, // isian
        'soal' => 'Ibukota Jawa Barat adalah...',
        'jawaban' => 'Bandung | Kota Bandung | Bdg',
    ];

    $transformed = $command->transformQuestion($legacyRow);

    expect($transformed['question_type'])->toBe(QuestionType::SHORT_ANSWER->value)
        ->and($transformed['answer_key'])->toBe(['Bandung', 'Kota Bandung', 'Bdg']);
});
