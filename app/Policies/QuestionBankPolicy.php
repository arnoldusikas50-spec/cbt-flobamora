<?php

namespace App\Policies;

use App\Models\QuestionBank;
use App\Models\User;

/**
 * Otorisasi bank soal: admin/panitia boleh semua bank; guru hanya bank miliknya
 * sendiri (teacher_id sama dengan baris guru milik user). Aturan ini sebelumnya
 * tersebar sebagai canAccessBank() di QuestionBankController, kini satu rumah —
 * dipakai trait MenjagaBankSoal dan dapat dipakai controller lain lewat Gate.
 *
 * Dipanggil langsung (bukan Gate::authorize) supaya bentuk respons error JSON
 * yang sudah ada tidak berubah — sama seperti TujuanPolicy.
 */
class QuestionBankPolicy
{
    public function bebas(?User $user): bool
    {
        return $user?->hasRole(['admin', 'panitia']) ?? false;
    }

    public function view(?User $user, QuestionBank $bank): bool
    {
        return $this->milik($user, $bank);
    }

    public function update(?User $user, QuestionBank $bank): bool
    {
        return $this->milik($user, $bank);
    }

    public function delete(?User $user, QuestionBank $bank): bool
    {
        return $this->milik($user, $bank);
    }

    /**
     * Bank terkunci bila masih ada jadwal aktif yang memakainya (FR-QB-08).
     * Perubahan isi bank yang terkunci ditolak controller sebelum menyentuh Policy.
     */
    public function terkunci(QuestionBank $bank): bool
    {
        if ($bank->examSchedules()->where('status', 'active')->exists()) {
            return true;
        }

        // Bank survei (Karakter / Sulingjar) yang menempel di jadwal reguler aktif
        // juga harus terkunci agar isi pernyataan tidak berubah saat siswa mengisi.
        return \App\Models\ExamScheduleSection::query()
            ->where('question_bank_id', $bank->id)
            ->where('is_active', true)
            ->whereHas('examSchedule', fn ($q) => $q->where('status', 'active'))
            ->exists();
    }

    public function milik(?User $user, QuestionBank $bank): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->bebas($user)) {
            return true;
        }

        return $user->hasRole('guru')
            && $user->teacher !== null
            && (int) $bank->teacher_id === (int) $user->teacher->id;
    }
}
