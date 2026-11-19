<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Student;
use Illuminate\Http\Request;

trait ResolvesStudent
{
    /**
     * Ambil data siswa milik user login. Tidak ada fallback ke siswa lain (G15).
     */
    protected function studentFor(Request $request): Student
    {
        $user = $request->user();

        $student = $user?->student ?? ($user ? Student::where('user_id', $user->id)->first() : null);

        if (! $student) {
            abort(403, 'Akun Anda tidak terhubung dengan data siswa. Hubungi panitia CBT.');
        }

        return $student;
    }
}
