<?php

namespace App\Enums;

/**
 * Hasil satu percobaan verifikasi kredensial login (web dan API).
 *
 * Controller pemanggil yang menerjemahkan status ini ke responsnya
 * masing-masing (ValidationException untuk web, JSON untuk API).
 */
enum LoginAttemptStatus: string
{
    case Throttled = 'throttled';
    case InvalidCredentials = 'invalid_credentials';
    case InactiveAccount = 'inactive_account';
    case WrongPortal = 'wrong_portal';
    case Success = 'success';
}
