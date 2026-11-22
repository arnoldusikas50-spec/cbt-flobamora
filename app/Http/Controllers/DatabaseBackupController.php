<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    /**
     * Display backup & restore page.
     */
    public function index(DatabaseBackupService $service): View
    {
        $backups = $service->getBackupsList();
        $dbDriver = DB::connection()->getDriverName();
        $databaseName = DB::connection()->getDatabaseName();
        $totalSize = $service->getTotalBackupSize();
        $latestBackup = $backups[0] ?? null;

        return view('cbt.admin.backup.index', compact('backups', 'dbDriver', 'databaseName', 'totalSize', 'latestBackup'));
    }

    /**
     * Trigger database backup creation.
     */
    public function create(Request $request, DatabaseBackupService $service): RedirectResponse
    {
        try {
            $format = $request->input('format', 'zip');
            $filename = $service->createBackup($format);
            return redirect()->back()->with('success', "Database berhasil dicadangkan: {$filename}");
        } catch (Exception $e) {
            return redirect()->back()->with('error', "Gagal mencadangkan database: {$e->getMessage()}");
        }
    }

    /**
     * Download backup file.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        $safeName = basename($filename);
        $path = storage_path("app/backups/{$safeName}");

        if (! file_exists($path)) {
            return redirect()->back()->with('error', 'Berkas cadangan tidak ditemukan.');
        }

        return response()->download($path, $safeName);
    }

    /**
     * Delete backup file.
     */
    public function destroy(string $filename, DatabaseBackupService $service): RedirectResponse
    {
        $deleted = $service->deleteBackup($filename);

        if ($deleted) {
            return redirect()->back()->with('success', 'Berkas cadangan berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Berkas cadangan tidak ditemukan atau gagal dihapus.');
    }

    /**
     * Restore database from uploaded backup file or existing backup file on server.
     */
    public function restore(Request $request, DatabaseBackupService $service): RedirectResponse
    {
        $mode = $request->input('restore_mode', 'upload');

        if ($mode === 'existing') {
            $request->validate([
                'existing_filename' => ['required', 'string'],
                'confirm_restore' => ['required', 'in:RESTORE'],
            ], [
                'existing_filename.required' => 'Pilih salah satu berkas cadangan dari server.',
                'confirm_restore.in' => 'Ketik konfirmasi kata "RESTORE" untuk melanjutkan pemulihan database.',
            ]);

            $target = $request->input('existing_filename');
        } else {
            $request->validate([
                'backup_file' => [
                    'required',
                    'file',
                    'max:102400', // max 100MB
                    function ($attribute, $value, $fail) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (! in_array($ext, ['sql', 'zip', 'txt'])) {
                            $fail('Berkas cadangan harus berekstensi .sql atau .zip.');
                        }
                    },
                ],
                'confirm_restore' => ['required', 'in:RESTORE'],
            ], [
                'backup_file.required' => 'Pilih berkas cadangan (.sql atau .zip) yang akan dipulihkan.',
                'confirm_restore.in' => 'Ketik konfirmasi kata "RESTORE" untuk melanjutkan pemulihan database.',
            ]);

            $target = $request->file('backup_file');
        }

        try {
            $service->restoreBackup($target);
            return redirect()->back()->with('success', 'Database berhasil dipulihkan (restore) ke sistem.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', "Pemulihan database gagal: {$e->getMessage()}");
        }
    }
}
