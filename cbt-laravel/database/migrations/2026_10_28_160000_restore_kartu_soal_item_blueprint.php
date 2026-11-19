<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'butir_soal')) {
                $table->longText('butir_soal')->nullable()->after('catatan');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'opsi_json')) {
                $table->json('opsi_json')->nullable()->after('butir_soal');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'jawaban_benar_json')) {
                $table->json('jawaban_benar_json')->nullable()->after('opsi_json');
            }
            if (! Schema::hasColumn('cbt_kartu_soal_item', 'pembahasan')) {
                $table->text('pembahasan')->nullable()->after('jawaban_benar_json');
            }
        });

        // Item blueprint tidak terikat bank/soal, jadi kedua kolom harus nullable.
        // dropForeign + change wajib dalam satu closure agar SQLite membangun ulang tabel sekali.
        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            $table->dropUnique(['kartu_soal_id', 'bank_id', 'soal_id']);
            $table->dropForeign(['bank_id']);
            $table->dropForeign(['soal_id']);

            $table->unsignedBigInteger('bank_id')->nullable()->change();
            $table->unsignedBigInteger('soal_id')->nullable()->change();
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            $table->foreign('bank_id')->references('id')->on('question_banks')->nullOnDelete();
            $table->foreign('soal_id')->references('id')->on('questions')->nullOnDelete();
            $table->unique(['kartu_soal_id', 'bank_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            $table->dropUnique(['kartu_soal_id', 'bank_id', 'soal_id']);
            $table->dropForeign(['bank_id']);
            $table->dropForeign(['soal_id']);

            $table->unsignedBigInteger('bank_id')->nullable(false)->change();
            $table->unsignedBigInteger('soal_id')->nullable(false)->change();
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            $table->foreign('bank_id')->references('id')->on('question_banks')->cascadeOnDelete();
            $table->foreign('soal_id')->references('id')->on('questions')->cascadeOnDelete();
            $table->unique(['kartu_soal_id', 'bank_id', 'soal_id']);
        });

        Schema::table('cbt_kartu_soal_item', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('cbt_kartu_soal_item', 'pembahasan') ? 'pembahasan' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'jawaban_benar_json') ? 'jawaban_benar_json' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'opsi_json') ? 'opsi_json' : null,
                Schema::hasColumn('cbt_kartu_soal_item', 'butir_soal') ? 'butir_soal' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
