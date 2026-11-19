<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Penyelarasan S5: kanal monitoring real-time hanya untuk staf pengawas.
Broadcast::channel('cbt-monitoring', function ($user) {
    return in_array($user->role ?? null, ['admin', 'panitia', 'guru'], true);
});
