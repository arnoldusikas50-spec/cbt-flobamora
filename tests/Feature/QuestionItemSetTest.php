<?php

use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('question can carry a shared stimulus and child items (item set)', function () {
    $bank = QuestionBank::create([
        'code' => 'BANK-ITEMSET-01',
        'name' => 'Item Set Test',
        'is_active' => true,
    ]);

    $parent = Question::create([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'stimulus' => '<p>Stimulus bersama: baca teks berikut.</p>',
        'content' => '',
        'tampilkan' => true,
    ]);

    // Nomor aktif unik per bank lintas jenis: induk dan setiap anak item set
    // memakai nomor sendiri, bukan berbagi nomor yang sama.
    $child1 = Question::create([
        'question_bank_id' => $bank->id,
        'parent_id' => $parent->id,
        'question_type' => 'pg',
        'number' => 2,
        'display_order' => 1,
        'content' => 'Pertanyaan anak 1',
        'answer_key' => 'A',
        'tampilkan' => true,
    ]);

    $child2 = Question::create([
        'question_bank_id' => $bank->id,
        'parent_id' => $parent->id,
        'question_type' => 'isian',
        'number' => 3,
        'display_order' => 2,
        'content' => 'Pertanyaan anak 2',
        'answer_key' => 'jawaban',
        'tampilkan' => true,
    ]);

    expect($parent->isItemSetParent())->toBeTrue();
    expect($parent->children)->toHaveCount(2);
    expect($child1->parent->id)->toBe($parent->id);
    expect($child2->display_order)->toBe(2);
    expect($parent->stimulus)->toContain('Stimulus bersama');
});
