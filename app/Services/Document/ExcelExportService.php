<?php

namespace App\Services\Document;

use App\Models\ExportHistory;
use App\Models\User;
use App\Exports\AnalisisSoalExport;
use App\Exports\HasilUjianExport;
use App\Exports\RekapNilaiExport;
use App\Exports\SiswaExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExcelExportService
{
    /**
     * Map module slug to export class.
     *
     * @var array<string, string>
     */
    protected array $exportMap = [
        'siswa'         => SiswaExport::class,
        'hasil_ujian'   => HasilUjianExport::class,
        'rekap_nilai'   => RekapNilaiExport::class,
        'analisis_soal' => AnalisisSoalExport::class,
    ];

    /**
     * Process an export request and store the generated file.
     *
     * @param  array{user: User, module: string, format: string, filters: array}  $input
     * @return array{success: bool, export: ExportHistory|null, errors: array}
     */
    public function process(array $input): array
    {
        $user = $input['user'];
        $module = $input['module'];
        $format = $input['format'];
        $filters = $input['filters'] ?? [];

        $exportClass = $this->exportMap[$module] ?? null;
        if (! $exportClass) {
            return [
                'success' => false,
                'export' => null,
                'errors' => [['message' => 'Modul export "'.$module.'" tidak didukung.']],
            ];
        }

        if (! in_array($format, ['xlsx', 'docx', 'pdf'], true)) {
            return [
                'success' => false,
                'export' => null,
                'errors' => [['message' => 'Format "'.$format.'" tidak didukung.']],
            ];
        }

        // Create export history record
        $export = ExportHistory::create([
            'user_id' => $user->id,
            'module' => $module,
            'format' => $format,
            'filters' => $filters,
            'file_path' => null,
            'status' => 'processing',
        ]);

        try {
            $exporter = new $exportClass($filters);
            $fileName = Str::random(20).'_'.$module.'_'.date('Ymd_His').'.'.$format;
            $diskPath = 'document-exports/'.$fileName;

            if ($format === 'xlsx') {
                Excel::store($exporter, $diskPath, 'local');
            } elseif ($format === 'docx') {
                // For docx, we delegate to WordGeneratorService
                $wordService = app(WordGeneratorService::class);
                $result = $wordService->generateFromExport($module, $filters, $fileName);
                if (! $result['success']) {
                    $export->update(['status' => 'failed', 'error_summary' => $result['errors']]);
                    return [
                        'success' => false,
                        'export' => $export,
                        'errors' => $result['errors'],
                    ];
                }
                $diskPath = $result['file_path'];
            } elseif ($format === 'pdf') {
                // Penyelarasan S4: PDF dirender dari ekspor yang sama lewat
                // writer Dompdf milik Laravel Excel (barryvdh/laravel-dompdf).
                Excel::store($exporter, $diskPath, 'local', \Maatwebsite\Excel\Excel::DOMPDF);
            }

            $export->update([
                'file_path' => $diskPath,
                'status' => 'completed',
            ]);

            return [
                'success' => true,
                'export' => $export,
                'errors' => [],
            ];
        } catch (\Throwable $e) {
            $export->update([
                'status' => 'failed',
            ]);

            return [
                'success' => false,
                'export' => $export,
                'errors' => [['message' => $e->getMessage()]],
            ];
        }
    }
}
