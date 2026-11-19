<?php

namespace App\Services\Document;

use App\Models\ImportHistory;
use App\Models\User;
use App\Imports\BankSoalImport;
use App\Imports\GuruImport;
use App\Imports\NilaiImport;
use App\Imports\SiswaImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class ExcelImportService
{
    /**
     * Map module slug to import class.
     *
     * @var array<string, string>
     */
    protected array $importMap = [
        'siswa'      => SiswaImport::class,
        'guru'       => GuruImport::class,
        'bank_soal'  => BankSoalImport::class,
        'nilai'      => NilaiImport::class,
    ];

    /**
     * Process an uploaded Excel/CSV file for import.
     *
     * @param  array{user: User, module: string, file: UploadedFile}  $input
     * @return array{success: bool, import: ImportHistory|null, errors: array}
     */
    public function process(array $input): array
    {
        $user = $input['user'];
        $module = $input['module'];
        $file = $input['file'];

        $importClass = $this->importMap[$module] ?? null;
        if (! $importClass) {
            return [
                'success' => false,
                'import' => null,
                'errors' => [['message' => 'Modul import "'.$module.'" tidak didukung.']],
            ];
        }

        // Store uploaded file temporarily
        $fileName = Str::random(20).'_'.$file->getClientOriginalName();
        $path = Storage::disk('local')->putFileAs('document-imports', $file, $fileName);

        // Create import history record
        $import = ImportHistory::create([
            'user_id' => $user->id,
            'module' => $module,
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
            'status' => 'processing',
        ]);

        try {
            $importer = new $importClass();
            // Baca dari salinan tersimpan (namanya mempertahankan ekstensi asli)
            // dan nyatakan tipe pembaca secara eksplisit: berkas temporer hasil
            // unggahan tidak berekstensi sehingga PhpSpreadsheet gagal menebak
            // formatnya ("No ReaderType or WriterType could be detected").
            $readerType = match (strtolower($file->getClientOriginalExtension())) {
                'csv' => \Maatwebsite\Excel\Excel::CSV,
                'xls' => \Maatwebsite\Excel\Excel::XLS,
                default => \Maatwebsite\Excel\Excel::XLSX,
            };
            $result = Excel::import($importer, $path, 'local', $readerType);

            $errors = $importer->getErrors() ?? [];

            $import->update([
                'total_rows' => $importer->rowCount ?? 0,
                'success_rows' => $importer->successCount ?? 0,
                'failed_rows' => count($errors),
                'status' => count($errors) > 0 ? 'completed_with_errors' : 'completed',
                'error_summary' => $errors,
            ]);

            // Clean up temp file
            Storage::disk('local')->delete($path);

            return [
                'success' => true,
                'import' => $import,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            $import->update([
                'status' => 'failed',
                'error_summary' => [['message' => $e->getMessage()]],
            ]);

            Storage::disk('local')->delete($path);

            return [
                'success' => false,
                'import' => $import,
                'errors' => [['message' => $e->getMessage()]],
            ];
        }
    }
}
