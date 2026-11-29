<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MaintenanceMiddleware — blokir seluruh aplikasi saat maintenance mode aktif.
 *
 * Port dari CI4 App\Filters\MaintenanceFilter. Admin, guru, panitia dan
 * pengawas tetap bisa mengakses aplikasi sehingga dapat mematikan mode
 * maintenance. Siswa, tamu, dan peran lain menerima halaman/response 503.
 *
 * URI yang tetap dapat diakses saat maintenance: login, halaman
 * maintenance, aset, dan semua rute API (JSON).
 */
class MaintenanceMiddleware
{
    /**
     * URI prefixes yang tetap terjangkau selama maintenance.
     *
     * @var list<string>
     */
    protected array $exceptRoutes = [
        'login',
        'logout',
        'admin/login',
        'admin/auth',
        'auth',
        'cbt/api',
        'api',
        'maintenance',
        'assets',
    ];

    /**
     * URI prefixes yang menanggapi JSON saat maintenance.
     *
     * @var list<string>
     */
    protected array $jsonRoutes = [
        'cbt/api',
        'api',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $uri = trim($request->path(), '/');

        if ($this->isExcepted($uri)) {
            return $next($request);
        }

        $service = app(MaintenanceService::class);

        if (! $service->isActive()) {
            return $next($request);
        }

        $user = $request->user();

        if ($user !== null && $service->roleCanBypass($user->role)) {
            return $next($request);
        }

        $message = $service->getMessage();
        $until = $service->getEndTimeDisplay();

        if ($this->wantsJson($request, $uri)) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'maintenance' => true,
                'maintenance_until' => $until,
            ], 503, ['Retry-After' => '3600']);
        }

        return response()->view('maintenance.index', [
            'message' => $message,
            'maintenance_until' => $until,
            'app_name' => config('app.name', 'CBT Platform'),
        ], 503, ['Retry-After' => '3600']);
    }

    protected function isExcepted(string $uri): bool
    {
        foreach ($this->exceptRoutes as $except) {
            if ($uri === $except || str_starts_with($uri, $except.'/')) {
                return true;
            }
        }

        return false;
    }

    protected function wantsJson(Request $request, string $uri): bool
    {
        foreach ($this->jsonRoutes as $prefix) {
            if ($uri === $prefix || str_starts_with($uri, $prefix.'/')) {
                return true;
            }
        }

        return $request->expectsJson() || $request->ajax();
    }
}
