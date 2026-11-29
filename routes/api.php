<?php

use App\Http\Controllers\Api\ApiCbtController;
use App\Http\Controllers\Api\AuthApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 untuk klien CBT eksternal (Exam Browser / Electron)
|--------------------------------------------------------------------------
| Path kompatibel dengan CI4 lama: /cbt/api/{login,jadwal,soal,save-jawaban,
| submit,audit,ping,logout}  (resolusi PRD FR-API-01, T2 — tanpa alias duplikat).
|
| Autentikasi statis: Authorization: Bearer <token> (User.api_token, sama
| dengan /api/v1/auth). Semua respons JSON; tidak ada sesi web.
| Rate limit: login/logout ketat, simpan-jawaban 60/menit, soal 120/menit.
*/

Route::prefix('cbt/api')->name('cbt.api.')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->name('login');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');

    Route::middleware('api.token')->group(function () {
        Route::get('/jadwal', [ApiCbtController::class, 'jadwal'])->name('jadwal');
        Route::middleware('throttle:120,1')->get('/soal', [ApiCbtController::class, 'soal'])->name('soal');
        Route::middleware('throttle:60,1')->post(
            '/save-jawaban',
            [ApiCbtController::class, 'saveJawaban']
        )->name('save_jawaban');
        Route::middleware('throttle:30,1')->post('/submit', [ApiCbtController::class, 'submit'])->name('submit');
        Route::middleware('throttle:60,1')->post('/audit', [ApiCbtController::class, 'audit'])->name('audit');
        Route::get('/ping', [ApiCbtController::class, 'ping'])->name('ping');
    });
});
