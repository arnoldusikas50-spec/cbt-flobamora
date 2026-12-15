<?php

use App\Http\Middleware\ApiTokenMiddleware;
use App\Http\Middleware\CbtRoleMiddleware;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureSingleStudentSession;
use App\Http\Middleware\MaintenanceMiddleware;
use App\Support\AuthRedirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'cbt.role' => CbtRoleMiddleware::class,
            'cbt.single_session' => EnsureSingleStudentSession::class,
            'api.token' => ApiTokenMiddleware::class,
            'maintenance' => MaintenanceMiddleware::class,
        ]);

        // Guest yang sesinya habis diarahkan ke portal login yang sesuai dengan
        // perannya: siswa -> /login, admin/guru/panitia/pengawas -> /auth.
        // Bagian yang diminta dan cookie `cbt_login_portal` (diisi saat login)
        // dipakai untuk menebak portal; lihat App\Support\AuthRedirect.
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => AuthRedirect::guestUrl($request));

        // Proxy terdepan (Nginx/LB) meneruskan X-Forwarded-*; tanpa ini $request->ip()
        // mencatat IP proxy sehingga throttle per-IP dan ip_address attempt salah.
        // Default percaya rentang privat/LAN sekolah; override lewat TRUSTED_PROXIES
        // (daftar CSV, mis. "10.0.0.1,192.168.1.10" atau "*" untuk mempercayai semua).
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1'))
        )));

        $middleware->trustProxies(
            at: $trustedProxies === [] ? null : $trustedProxies,
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO,
        );

        // Maintenance middleware berjalan pada semua rute web (selain yang dikecualikan di dalamnya).
        $middleware->web(prepend: [
            MaintenanceMiddleware::class,
        ]);

        // Setelah grup web lengkap (session sudah jalan, sebelum middleware rute):
        // akun nonaktif atau sesi yang dicabut tidak boleh lanjut walau cookie-nya masih ada.
        // Pemeriksaan sesi tunggal siswa juga berjalan di sini agar berlaku di semua rute web.
        $middleware->web(append: [
            EnsureActiveAccount::class,
        ]);

        // Dua grup ini melayani klien non-browser (Exam Browser/Electron) yang otentikasinya
        // lewat Authorization: Bearer, bukan cookie sesi. Client tersebut tidak pernah punya
        // cookie XSRF-TOKEN, jadi menuntut token CSRF berarti menutup jalur itu: 419 untuk
        // setiap save-jawaban/submit di produksi. Ancaman CSRF sendiri tidak berlaku karena
        // tidak ada kredibilitas ambient — permintaan tanpa header bearer ditolak ApiTokenMiddleware.
        // Batasnya selektif: hanya dua prefix ini, seluruh rute web lain tetap diperiksa.
        $middleware->validateCsrfTokens(except: [
            'cbt/api/*',
            'api/v1/auth/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 401 JSON: selain pesan, sertakan URL portal login yang tepat untuk peran
        // user (siswa -> /login, staf -> /auth) supaya klien bisa langsung
        // mengalihkan. Dipakai oleh layout admin/siswa & handler 401 global.
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'code' => 'UNAUTHENTICATED',
                    'redirect' => AuthRedirect::guestUrl($request),
                ], 401);
            }

            // Bukan JSON: biarkan alur default (redirect ke redirectGuestsTo).
            return null;
        });
    })->create();
