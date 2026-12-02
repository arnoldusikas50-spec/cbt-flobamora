<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Penyelarasan S5: kanal monitoring real-time hanya untuk staf pengawas.
Broadcast::channel('cbt-monitoring', function ($user) {
    return in_array($user->role ?? null, ['admin', 'panitia', 'guru', 'pengawas'], true);
});

// Kanal privat per-attempt untuk mendorong sinyal aksi pengawas ke layar ujian siswa.
Broadcast::channel('exam.attempt.{attemptId}', function ($user, int $attemptId) {
    if (! $user) {
        return false;
    }

    $attempt = \App\Models\ExamAttempt::find($attemptId);
    if (! $attempt) {
        return false;
    }

    $student = $user->student ?? \App\Models\Student::where('user_id', $user->id)->first();

    return $student && (int) $student->id === (int) $attempt->student_id;
});
