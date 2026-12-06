<?php

namespace App\Policies;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use App\Models\User;

/**
 * Otorisasi modul Tujuan Pembelajaran.
 *
 * Dipanggil langsung oleh controller (bukan Gate::authorize) supaya bentuk
 * respons error JSON yang sudah ada tidak berubah. Aturan kepemilikan untuk
 * jalur non-HTTP tetap dijaga app/Actions/Tujuan (milikGuru/dipakaiOleh).
 */
class TujuanPolicy
{
    /**
     * Admin/panitia bebas memilih guru mana pun (setara PenugasanGuruService::bebas).
     */
    public function bebas(?User $user): bool
    {
        return $user?->hasRole(['admin', 'panitia']) ?? false;
    }

    /**
     * Persetujuan/penolakan TP adalah wewenang reviewer — guru tidak boleh
     * menyetujui TP-nya sendiri.
     */
    public function menyetujui(?User $user): bool
    {
        return $this->bebas($user);
    }

    /**
     * Guru hanya menyentuh TP milik baris Teacher-nya sendiri;
     * admin/panitia boleh menyentuh TP guru mana pun.
     */
    public function milik(User $user, TujuanPembelajaran $tp): bool
    {
        if ($this->bebas($user)) {
            return true;
        }

        $guru = Teacher::query()->where('user_id', $user->id)->first();

        return $guru !== null && (int) $tp->teacher_id === (int) $guru->id;
    }

    public function view(User $user, TujuanPembelajaran $tp): bool
    {
        return $this->milik($user, $tp);
    }

    public function update(User $user, TujuanPembelajaran $tp): bool
    {
        return $this->milik($user, $tp);
    }

    public function delete(User $user, TujuanPembelajaran $tp): bool
    {
        return $this->milik($user, $tp);
    }

    public function duplicate(User $user, TujuanPembelajaran $tp): bool
    {
        return $this->milik($user, $tp);
    }

    public function approve(User $user, TujuanPembelajaran $tp): bool
    {
        return $this->bebas($user);
    }
}
