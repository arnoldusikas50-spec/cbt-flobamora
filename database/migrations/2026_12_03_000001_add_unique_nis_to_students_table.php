<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NIS kosong ('') bukan nomor induk: samakan dengan NULL supaya beberapa
        // baris tanpa NIS tidak dianggap duplikat oleh indeks unik (MySQL dan
        // SQLite mengizinkan banyak NULL pada kolom unik).
        DB::table('students')->where('nis', '')->update(['nis' => null]);

        // Periksa duplikat lebih dulu: membuat indeks unik di atas data ganda
        // hanya menghasilkan error SQL yang tidak menyebut NIS mana yang bentrok.
        $duplicates = DB::table('students')
            ->select('nis', DB::raw('COUNT(*) as jumlah'))
            ->whereNotNull('nis')
            ->groupBy('nis')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('nis')
            ->pluck('nis');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat membuat indeks unik students.nis: masih ada '
                .$duplicates->count().' NIS ganda ('.$duplicates->take(20)->implode(', ')
                .($duplicates->count() > 20 ? ', ...' : '')
                .'). Gabungkan atau ubah baris tersebut, lalu jalankan ulang migrasi.'
            );
        }

        $indexNames = collect(Schema::getIndexes('students'))->pluck('name');

        Schema::table('students', function (Blueprint $table) use ($indexNames) {
            // Indeks biasa lama pada kolom yang sama diganti indeks unik.
            if ($indexNames->contains('students_nis_index')) {
                $table->dropIndex('students_nis_index');
            }

            $table->unique('nis', 'students_nis_unique');
        });
    }

    public function down(): void
    {
        $indexNames = collect(Schema::getIndexes('students'))->pluck('name');

        Schema::table('students', function (Blueprint $table) use ($indexNames) {
            if ($indexNames->contains('students_nis_unique')) {
                $table->dropUnique('students_nis_unique');
            }

            $table->index('nis', 'students_nis_index');
        });
    }
};
