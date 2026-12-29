<?php

use App\Models\QuestionBank;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('migrasi unik nomor merapikan nomor ganda aktif sebelum membuat indeks', function () {
    $bank = QuestionBank::create([
        'code' => 'BANK-NOMOR-01',
        'name' => 'Bank Nomor Ganda',
        'is_active' => true,
    ]);

    // Lepas indeks unik agar data lama berganda bisa disimulasikan.
    DB::statement('DROP INDEX IF EXISTS questions_bank_active_number_unique');

    $baris = fn (int $number, ?string $deletedAt = null) => DB::table('questions')->insertGetId([
        'question_bank_id' => $bank->id,
        'question_type' => 'pg',
        'number' => $number,
        'content' => '<p>Butir '.$number.'</p>',
        'tampilkan' => true,
        'deleted_at' => $deletedAt,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $pertama = $baris(1);
    $kedua = $baris(1);
    $ketiga = $baris(2);
    $terhapus = $baris(1, now()->toDateTimeString());

    $migrasi = require database_path('migrations/2026_12_28_000001_add_unique_active_number_to_questions_table.php');
    $migrasi->up();

    $nomor = DB::table('questions')->where('question_bank_id', $bank->id)->pluck('number', 'id');

    // Baris aktif pertama tetap di nomor 1, ganda dipindah ke nomor bebas setelah
    // nomor tertinggi bank (2). Baris terhapus lunak tidak disentuh.
    expect((int) $nomor[$pertama])->toBe(1)
        ->and((int) $nomor[$ketiga])->toBe(2)
        ->and((int) $nomor[$kedua])->toBe(3)
        ->and((int) $nomor[$terhapus])->toBe(1);

    // Indeks unik aktif berlaku setelah migrasi.
    expect(fn () => $baris(1))->toThrow(QueryException::class);
});
