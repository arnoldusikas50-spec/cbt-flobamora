<?php

use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Hardening',
        'username' => 'adm_hardening',
        'email' => 'adm_hardening@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'HRD-01',
        'name' => 'Bank Hardening',
        'options_count' => 5,
        'is_active' => true,
    ]);
});

test('butir induk stimulus yang masih punya anak tidak bisa dihapus', function () {
    $induk = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'stimulus' => '<p>Stimulus bersama</p>',
        'content' => '<p>Induk</p>',
        'answer_key' => ['A'],
    ]);

    $anak = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 2,
        'parent_id' => $induk->id,
        'content' => '<p>Anak</p>',
        'answer_key' => ['B'],
    ]);

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.question_banks.questions.destroy', $induk->id))
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(Question::find($induk->id))->not->toBeNull()
        ->and(Question::find($anak->id))->not->toBeNull();

    // Setelah anak dilepas, induk boleh dihapus.
    $anak->update(['parent_id' => null]);

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.question_banks.questions.destroy', $induk->id))
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('unduh gambar dari URL internal ditolak sebelum ada permintaan HTTP', function () {
    Http::fake();

    foreach (['http://127.0.0.1/gambar.png', 'http://localhost/gambar.png', 'http://192.168.1.8/gambar.png'] as $url) {
        $this->actingAs($this->admin)
            ->postJson(route('cbt.question_banks.upload_remote_image'), ['url' => $url])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    Http::assertNothingSent();
});

test('restore menolak berkas backup dengan nomor butir ganda', function () {
    $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.restore_backup'), [
            'bank' => ['code' => 'RST-GANDA', 'name' => 'Backup Ganda'],
            'questions' => [
                ['content' => '<p>Satu</p>', 'number' => 1],
                ['content' => '<p>Dua</p>', 'number' => 1],
            ],
        ])
        ->assertStatus(422);

    expect(QuestionBank::where('code', 'RST-GANDA')->exists())->toBeFalse();
});

test('hapus bank ikut men-soft-delete seluruh butirnya', function () {
    $soal = Question::create([
        'question_bank_id' => $this->bank->id,
        'question_type' => 'pg',
        'number' => 1,
        'content' => '<p>Butir bank terhapus</p>',
        'answer_key' => ['A'],
    ]);

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.question_banks.destroy', $this->bank->id))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($this->bank->fresh()->trashed())->toBeTrue()
        ->and($soal->fresh()->trashed())->toBeTrue();
});

test('per_page daftar bank dibatasi maksimal 100', function () {
    $this->actingAs($this->admin)
        ->getJson(route('cbt.question_banks.index', ['per_page' => 99999]))
        ->assertOk()
        ->assertJsonPath('data.per_page', 100);
});

test('alias /cbtbanksoal/* AI memakai batas laju yang sama dengan rute kanonik', function () {
    $status = [];
    for ($i = 0; $i < 16; $i++) {
        $status[] = $this->actingAs($this->admin)
            ->postJson('/cbtbanksoal/generate_ai', ['bank_id' => $this->bank->id])
            ->status();
    }

    expect($status[0])->not->toBe(429)
        ->and($status)->toContain(429);
});

test('tambah butir lewat API tercatat di audit butir', function () {
    $id = $this->actingAs($this->admin)
        ->postJson(route('cbt.question_banks.questions.store'), [
            'question_bank_id' => $this->bank->id,
            'question_type' => 'pg',
            'content' => '<p>Butir audit API</p>',
            'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat', 'E' => 'Lima'],
            'answer_key' => 'A',
        ])
        ->assertCreated()
        ->json('data.id');

    expect(QuestionAudit::where('question_id', $id)->where('aksi', 'CREATE')->exists())->toBeTrue();
});
