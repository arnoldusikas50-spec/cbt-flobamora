<?php

namespace App\Http\Controllers;

use App\Models\DapodikLog;
use App\Models\DapodikSetting;
use App\Services\DapodikSyncService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DapodikController extends Controller
{
    /**
     * Display Dapodik integration dashboard.
     */
    public function index(DapodikSyncService $service): View
    {
        $setting = DapodikSetting::instance();
        $stats = $service->getSyncStats();
        $logs = DapodikLog::with('user')->orderBy('id', 'desc')->limit(20)->get();

        return view('cbt.admin.dapodik.index', compact('setting', 'stats', 'logs'));
    }

    /**
     * Save Dapodik API configuration.
     */
    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'server_url' => ['required', 'url', 'max:255'],
            'npsn' => ['required', 'string', 'max:20'],
            'secret_token' => ['nullable', 'string', 'max:255'],
            'semester_id' => ['required', 'string', 'max:15'],
            'auto_sync' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['auto_sync'] = $request->has('auto_sync');
        $validated['is_active'] = $request->has('is_active');

        // Token tidak pernah ditampilkan kembali di form. Kolom kosong berarti
        // "token lama dipertahankan", bukan "hapus token".
        if (blank($validated['secret_token'] ?? null)) {
            unset($validated['secret_token']);
        }

        $setting = DapodikSetting::instance();
        $setting->update($validated);

        return redirect()->back()->with('success', 'Konfigurasi Web Service Dapodik berhasil disimpan.');
    }

    /**
     * Test connection to Dapodik server via AJAX.
     */
    public function testConnection(Request $request, DapodikSyncService $service): JsonResponse
    {
        $setting = DapodikSetting::instance();
        $serverUrl = trim((string) $request->input('server_url', '')) ?: ($setting->server_url ?: 'http://localhost:5774');
        $npsn = trim((string) $request->input('npsn', '')) ?: (string) $setting->npsn;

        // Form tidak lagi mengirim ulang token tersimpan; bila kolom dibiarkan
        // kosong, uji koneksi memakai token yang sudah tersimpan.
        $token = trim((string) $request->input('secret_token', ''));
        if ($token === '') {
            $token = (string) $setting->secret_token;
        }

        $result = $service->testConnection($serverUrl, $npsn, $token);

        return response()->json($result);
    }

    /**
     * Trigger synchronization.
     */
    public function sync(Request $request, DapodikSyncService $service): RedirectResponse|JsonResponse
    {
        $entity = $request->input('entity', 'all');
        $setting = DapodikSetting::instance();

        $result = $service->sync($entity, $setting, $request->user()?->id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if ($result['status']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * Hapus seluruh riwayat log sinkronisasi — hanya admin.
     * Data master hasil sinkronisasi tidak terpengaruh.
     */
    public function destroyLogs(): RedirectResponse
    {
        $deleted = DapodikLog::count();
        DapodikLog::query()->delete();

        return redirect()->back()->with('success', "Riwayat sinkronisasi berhasil dihapus ({$deleted} log).");
    }
}
