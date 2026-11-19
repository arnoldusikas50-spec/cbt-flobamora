<?php

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin',
        'username' => 'admin_editor',
        'email' => 'admin_editor@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-EDITOR-01',
        'name' => 'Bank Soal Editor',
        'options_count' => 5,
        'total_questions' => 0,
        'is_active' => true,
    ]);
});

test('respons simpan butir PG memuat field tipe untuk cache editor', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 1,
            'jenis' => 1,
            'soal' => '<p>SOAL-PG</p>',
            'opsi_a' => 'OPSI-A',
            'opsi_b' => 'OPSI-B',
            'opsi_c' => '',
            'opsi_d' => '',
            'opsi_e' => '',
            'jawaban' => 'A',
            'kesulitan' => 2,
            'bloom' => 'C2',
            'bobot' => 1,
        ]);

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('question.type', 1)
        ->assertJsonPath('question.number', 1)
        ->assertJsonPath('question.content', '<p>SOAL-PG</p>')
        ->assertJsonPath('question.answer_key', ['A'])
        ->assertJsonPath('question.matching_left', [])
        ->assertJsonPath('question.matching_right', [])
        ->assertJsonPath('question.audio_url', null);
});

test('respons simpan butir menjodohkan membawa tipe dan pasangan lengkap', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 3,
            'jenis' => 3,
            'soal' => '<p>SOAL-JODOH</p>',
            'matching_pairs' => [
                'left' => ['KIRI-1', 'KIRI-2'],
                'right' => ['KANAN-1', 'KANAN-2'],
            ],
            'kesulitan' => 3,
            'bloom' => 'C4',
            'bobot' => 2,
        ]);

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('question.type', 3)
        ->assertJsonPath('question.matching_left', ['KIRI-1', 'KIRI-2'])
        ->assertJsonPath('question.matching_right', ['KANAN-1', 'KANAN-2']);
});

test('butir menjodohkan tersimpan dengan answer_key matriks yang dapat dinilai', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 3,
            'jenis' => 3,
            'soal' => '<p>SOAL-JODOH</p>',
            'matching_pairs' => [
                'left' => ['KIRI-1', 'KIRI-2'],
                'right' => ['KANAN-1', 'KANAN-2'],
            ],
        ])->assertOk();

    $kunci = Question::where('question_bank_id', $this->bank->id)->where('number', 3)->firstOrFail()->answer_key;

    // Bentuk pasangan tidak dikenali penilai, jadi yang tersimpan harus matriks CI4.
    expect($kunci['jawaban'][0])->toBe(['#', 'KANAN-1', 'KANAN-2'])
        ->and($kunci['jawaban'][1])->toBe(['KIRI-1', '1', '0'])
        ->and($kunci['jawaban'][2])->toBe(['KIRI-2', '0', '1'])
        ->and($kunci['type'])->toBe('radio');
});

test('respons simpan butir isian dan esai membawa tipe yang benar', function () {
    $isian = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 4,
            'jenis' => 4,
            'soal' => '<p>SOAL-ISIAN</p>',
            'jawaban_isian' => 'KUNCI-ISIAN',
        ]);

    $isian->assertOk()
        ->assertJsonPath('question.type', 4)
        ->assertJsonPath('question.answer_key', ['KUNCI-ISIAN']);

    $esai = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.save_soal_ajax'), [
            'bank_id' => $this->bank->id,
            'nomor_soal' => 5,
            'jenis' => 5,
            'soal' => '<p>SOAL-ESAI</p>',
            'rubrik' => 'RUBRIK-ESAI',
        ]);

    $esai->assertOk()
        ->assertJsonPath('question.type', 5)
        ->assertJsonPath('question.answer_key', ['RUBRIK-ESAI']);
});
