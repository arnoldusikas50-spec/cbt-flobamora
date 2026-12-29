<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks untuk filter kalibrasi di daftar bank soal. Filter memakai
 * whereHas('questions') pada facility_index, discrimination_index, bloom_level,
 * dan tujuan_pembelajaran_id; semuanya dimulai dari question_bank_id, jadi
 * indeks komposit berawalan kolom itu yang dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->index(['question_bank_id', 'bloom_level'], 'questions_bank_bloom_idx');
            $table->index(['question_bank_id', 'tujuan_pembelajaran_id'], 'questions_bank_tujuan_idx');
            $table->index(['question_bank_id', 'facility_index'], 'questions_bank_facility_idx');
            $table->index(['question_bank_id', 'discrimination_index'], 'questions_bank_discrimination_idx');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_bloom_idx');
            $table->dropIndex('questions_bank_tujuan_idx');
            $table->dropIndex('questions_bank_facility_idx');
            $table->dropIndex('questions_bank_discrimination_idx');
        });
    }
};
