<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\ExportHistory;
use App\Models\ImportHistory;
use App\Models\Student;
use App\Jobs\GenerateExamReport;
use App\Jobs\ProcessExcelImport;
use App\Services\Document\DocumentTemplateService;
use App\Services\Document\ExcelExportService;
use App\Services\Document\ExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $imports = ImportHistory::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(10)->withQueryString();

        $exports = ExportHistory::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(10)->withQueryString();

        $templateService = app(DocumentTemplateService::class);
        $templates = $templateService->listTemplates();

        return view('cbt.document.index', [
            'imports' => $imports,
            'exports' => $exports,
            'templates' => $templates,
            'importModules' => config('document.import_modules'),
            'exportModules' => config('document.export_modules'),
            'exportFormats' => config('document.export_formats'),
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'file_siswa' => ['required', 'file', 'max:'.config('document.max_import_size', 10240)],
        ]);

        $service = app(ExcelImportService::class);
        $result = $service->process([
            'user' => $request->user(),
            'module' => $request->input('module'),
            'file' => $request->file('file_siswa'),
        ]);
        \Log::debug('Import result debug:', [
            'success' => $result['success'],
            'errors' => $result['errors'],
            'import_id' => $result['import']?->id,
            'students_count' => Student::count(),
            'students' => Student::all()->pluck('nis', 'classroom_id', 'name')->toArray(),
        ]);

        if ($result['success']) {
            $import = $result['import'];
            $message = "Berhasil mengimpor {$import->success_rows} dari {$import->total_rows} baris.";
            if ($import->failed_rows > 0) {
                $message .= " {$import->failed_rows} baris gagal.";
            }
            return redirect()->route('cbt.documents.index')->with('success', $message);
        }

        return redirect()->route('cbt.documents.index')
            ->with('error', 'Import gagal: '.implode(', ', array_column($result['errors'], 'message')));
    }

    public function export(Request $request)
    {
        $request->validate([
            'module' => ['required', 'string', 'in:'.implode(',', array_keys(config('document.export_modules')))],
            'format' => ['required', 'string', 'in:'.implode(',', config('document.export_formats'))],
        ]);

        $useQueue = config('document.use_queue', false);

        if ($useQueue) {
            GenerateExamReport::dispatch([
                'module' => $request->input('module'),
                'format' => $request->input('format'),
                'filters' => $request->input('filters', []),
            ], $request->user()->id);

            return redirect()->route('cbt.documents.index')
                ->with('success', 'Export sedang diproses di latar belakang. File akan segera tersedia untuk diunduh.');
        }

        $service = app(ExcelExportService::class);
        $result = $service->process([
            'user' => $request->user(),
            'module' => $request->input('module'),
            'format' => $request->input('format'),
            'filters' => $request->input('filters', []),
        ]);

        if ($result['success']) {
            return redirect()->route('cbt.documents.index')
                ->with('success', 'Berhasil mengekspor data '.$result['export']->module.'.');
        }

        return redirect()->route('cbt.documents.index')
            ->with('error', 'Export gagal: '.implode(', ', array_column($result['errors'], 'message')));
    }

    public function download(ExportHistory $export)
    {
        if (! $export->file_path || ! Storage::disk('local')->exists($export->file_path)) {
            return redirect()->route('cbt.documents.index')->with('error', 'File tidak ditemukan.');
        }

        return Storage::disk('local')->download($export->file_path);
    }

    public function showImport(ImportHistory $import)
    {
        return view('cbt.document.import_detail', [
            'import' => $import,
        ]);
    }

    public function uploadTemplate(Request $request)
    {
        $request->validate([
            'template' => ['required', 'file', 'mimes:docx,doc'],
        ]);

        $templateService = app(DocumentTemplateService::class);
        $fileName = $templateService->storeTemplate($request->file('template'));

        return redirect()->route('cbt.documents.index')
            ->with('success', 'Template '.$fileName.' berhasil diunggah.');
    }

    /**
     * Download a Word document template.
     */
    public function downloadTemplate(string $template)
    {
        $templateService = app(DocumentTemplateService::class);
        if (! $templateService->exists($template)) {
            return redirect()->route('cbt.documents.index')
                ->with('error', 'Template tidak ditemukan.');
        }

        return Storage::disk('local')->download($templateService->path($template));
    }

    /**
     * Download import format template (CSV) for a specific module.
     */
    public function downloadImportTemplate(string $module)
    {
        $templates = [
            'siswa' => [
                'headers' => ['No', 'Nama Lengkap Siswa', 'NIS', 'NISN', 'Username', 'Password', 'Jenis Kelamin (L/P)', 'Kelas'],
                'rows' => [
                    ['1', 'Achmad Rifai', '2025001', '0081234567', '2025001', 'siswa123', 'L', 'X-A'],
                    ['2', 'Bella Ananda', '2025002', '0081234568', '2025002', 'siswa123', 'P', 'X-A'],
                ],
                'filename' => 'template_import_siswa.csv',
            ],
            'guru' => [
                'headers' => ['Nama', 'NIP', 'Username', 'Password', 'Email', 'Mapel', 'Jabatan'],
                'rows' => [
                    ['1', 'Achmad Rifai', 'G001', '2025001', 'guru123', 'arifai@sekolah.sch.id', 'Matematika', '1'],
                    ['2', 'Bella Ananda', 'G002', '2025002', 'guru123', 'bananda@sekolah.sch.id', 'Bahasa Indonesia', '2'],
                ],
                'filename' => 'template_import_guru.csv',
            ],
            'bank_soal' => [
                'headers' => ['Judul', 'Kode', 'Mapel', 'Deskripsi', 'Status'],
                'rows' => [
                    ['1', 'Ujian Matematika Kelas X', 'MAT-001', 'Matematika', 'Bank soal matematika kelas X semester ganjil', 'draft'],
                    ['2', 'Ujian Bahasa Indonesia Kelas X', 'BIN-001', 'Bahasa Indonesia', 'Bank soal bahasa Indonesia kelas X semester ganjil', 'draft'],
                ],
                'filename' => 'template_import_bank_soal.csv',
            ],
            'nilai' => [
                'headers' => ['NIS', 'Mapel', 'Jenis', 'Nilai'],
                'rows' => [
                    ['1', '2025001', 'Matematika', 'akhir', '85'],
                    ['2', '2025002', 'Bahasa Indonesia', 'akhir', '90'],
                ],
                'filename' => 'template_import_nilai.csv',
            ],
        ];

        $template = $templates[$module] ?? null;
        if (! $template) {
            return redirect()->route('cbt.documents.index')
                ->with('error', 'Template import untuk modul "'.$module.'" tidak tersedia.');
        }

        $headers = $template['headers'];
        $rows = $template['rows'];
        $filename = $template['filename'];

        $callback = function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function generateFromTemplate(Request $request)
    {
        $request->validate([
            'template' => ['required', 'string'],
            'output_name' => ['nullable', 'string', 'max:255'],
        ]);

        $data = $request->except(['template', 'output_name', '_token']);

        $templateService = app(DocumentTemplateService::class);
        if (! $templateService->exists($request->input('template'))) {
            return redirect()->route('cbt.documents.index')
                ->with('error', 'Template tidak ditemukan.');
        }

        $wordService = app(\App\Services\Document\WordGeneratorService::class);
        $result = $wordService->generateFromTemplate([
            'template' => $request->input('template'),
            'data' => $data,
            'output_name' => $request->input('output_name'),
        ]);

        if ($result['success']) {
            return redirect()->route('cbt.documents.index')
                ->with('success', 'Dokumen berhasil dihasilkan.');
        }

        return redirect()->route('cbt.documents.index')
            ->with('error', 'Gagal menghasilkan dokumen: '.implode(', ', array_column($result['errors'], 'message')));
    }
}