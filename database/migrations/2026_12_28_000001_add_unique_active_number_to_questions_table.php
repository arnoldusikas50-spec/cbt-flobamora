<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor aktif ganda pada data lama membuat pembuatan indeks unik gagal.
        // Rapikan lebih dulu: satu nomor hanya boleh dipegang satu butir aktif
        // per bank, lintas semua jenis soal.
        $this->bereskanNomorGanda();

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if (! Schema::hasColumn('questions', 'active_number')) {
                Schema::table('questions', function (Blueprint $table) {
                    $table->unsignedInteger('active_number')
                        ->nullable()
                        ->virtualAs('IF(deleted_at IS NULL, number, NULL)')
                        ->after('number');
                });
            }

            Schema::table('questions', function (Blueprint $table) {
                $table->unique(['question_bank_id', 'active_number'], 'questions_bank_active_number_unique');
            });
        } elseif ($driver === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS questions_bank_active_number_unique ON questions (question_bank_id, number) WHERE deleted_at IS NULL'
            );
        } elseif ($driver === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS questions_bank_active_number_unique ON questions (question_bank_id, number) WHERE deleted_at IS NULL'
            );
        }
    }

    /**
     * Pindahkan butir aktif bernomor ganda ke nomor kosong setelah nomor tertinggi
     * bank itu. Baris paling awal (id terkecil) dipertahankan di nomor aslinya.
     * Baris terhapus lunak tidak disentuh karena tidak ikut indeks unik.
     */
    private function bereskanNomorGanda(): void
    {
        if (! Schema::hasTable('questions')) {
            return;
        }

        $kelompok = DB::table('questions')
            ->select('question_bank_id', 'number')
            ->whereNull('deleted_at')
            ->groupBy('question_bank_id', 'number')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('question_bank_id')
            ->orderBy('number')
            ->get();

        foreach ($kelompok as $satu) {
            $bankId = (int) $satu->question_bank_id;

            $idGanda = DB::table('questions')
                ->where('question_bank_id', $bankId)
                ->where('number', (int) $satu->number)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->pluck('id');

            // Simpan baris pertama di nomor aslinya, sisanya dipindah.
            $idGanda->shift();

            $nomor = (int) DB::table('questions')
                ->where('question_bank_id', $bankId)
                ->max('number');

            foreach ($idGanda as $id) {
                do {
                    $nomor++;
                } while (DB::table('questions')
                    ->where('question_bank_id', $bankId)
                    ->where('number', $nomor)
                    ->exists());

                DB::table('questions')
                    ->where('id', $id)
                    ->update(['number' => $nomor]);
            }
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropUnique('questions_bank_active_number_unique');
                if (Schema::hasColumn('questions', 'active_number')) {
                    $table->dropColumn('active_number');
                }
            });
        } else {
            DB::statement('DROP INDEX IF EXISTS questions_bank_active_number_unique');
        }
    }
};
