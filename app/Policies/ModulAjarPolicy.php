<?php

namespace App\Policies;

use App\Models\Kurikulum\ModulAjar;
use App\Models\Teacher;
use App\Models\User;

/**
 * Otorisasi Modul Ajar / RPM: guru hanya mengakses modul miliknya;
 * admin/panitia/waka kurikulum memiliki akses lintas guru.
 */
class ModulAjarPolicy
{
    public function bebas(?User $user): bool
    {
        return $user?->hasRole(['admin', 'panitia']) ?? false;
    }

    public function view(User $user, ModulAjar $modul): bool
    {
        return $this->bebas($user) || $this->milik($user, $modul);
    }

    public function update(User $user, ModulAjar $modul): bool
    {
        return $this->bebas($user) || $this->milik($user, $modul);
    }

    public function milik(User $user, ModulAjar $modul): bool
    {
        $guru = Teacher::query()->where('user_id', $user->id)->first();

        return $guru !== null && (int) $modul->teacher_id === (int) $guru->id;
    }
}
