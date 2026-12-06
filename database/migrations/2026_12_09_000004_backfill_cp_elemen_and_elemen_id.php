<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        (new \App\Services\CpElemenSync())->backfillSemua();
    }

    public function down(): void
    {
        // Backfill tidak dibalik otomatis: rollback skema di migration sebelumnya
        // menghapus tabel/kolom yang terkait.
    }
};