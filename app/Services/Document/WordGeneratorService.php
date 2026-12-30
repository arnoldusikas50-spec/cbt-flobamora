<?php

namespace App\Services\Document;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\TemplateProcessor;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WordGeneratorService
{
    protected string $templatePath;

    public function __construct()
    {
        $this->templatePath = config('document.template_path', resource_path('document-templates'));
    }

    /**
     * Generate a Word document from a template with placeholder replacement.
     *
     * @param  array{template: string, data: array<string, mixed>, output_name?: string}  $input
     * @return array{success: bool, file_path?: string, errors: array}
     */
    public function generateFromTemplate(array $input): array
    {
        $template = $input['template'] ?? null;
        $data = $input['data'] ?? [];
        $outputName = $input['output_name'] ?? 'document_'.date('Ymd_His').'.docx';

        if (! $template) {
            return [
                'success' => false,
                'file_path' => null,
                'errors' => [['message' => 'Template tidak ditentukan.']],
            ];
        }

        $templatePath = $this->templatePath.'/'.$template;
        if (! file_exists($templatePath)) {
            return [
                'success' => false,
                'file_path' => null,
                'errors' => [['message' => 'Template file '.$template.' tidak ditemukan.']],
            ];
        }

        try {
            $templateProcessor = new TemplateProcessor($templatePath);

            foreach ($data as $key => $value) {
                $templateProcessor->setValue('{{'.$key.'}}', (string) $value);
            }

            $outputPath = 'document-exports/'.$outputName;
            Storage::disk('local')->put($outputPath, $templateProcessor->save());

            return [
                'success' => true,
                'file_path' => $outputPath,
                'errors' => [],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'file_path' => null,
                'errors' => [['message' => $e->getMessage()]],
            ];
        }
    }

    /**
     * Generate a Word document from export data (delegate to Excel data + Word format).
     * Creates a simple table-based Word document from export data.
     *
     * @param  string  $module
     * @param  array  $filters
     * @param  string  $fileName
     * @return array{success: bool, file_path?: string, errors: array}
     */
    public function generateFromExport(string $module, array $filters, string $fileName): array
    {
        try {
            $phpWord = new PhpWord();
            $phpWord->setDefaultFontName('Bookman Old Style');
            $phpWord->setDefaultFontSize(10);
            $section = $phpWord->addSection();

            // Title
            $section->addText('Laporan '.$module, ['bold' => true, 'size' => 16, 'name' => 'Bookman Old Style']);
            $section->addText('Tanggal: '.date('d/m/Y H:i:s'), ['size' => 10, 'name' => 'Bookman Old Style']);
            $section->addTextBreak(2);

            // Get data from the appropriate export class
            $data = $this->getExportData($module, $filters);

            if (empty($data)) {
                $section->addText('Tidak ada data untuk diekspor.', ['size' => 10, 'name' => 'Bookman Old Style']);
            } else {
                // Create table
                $headers = array_keys($data[0]);
                $table = $section->addTable(['borderSize' => 6, 'borderColor' => '000000']);

                // Header row
                $headerRow = $table->addRow();
                foreach ($headers as $header) {
                    $headerRow->addCell()->addText($header, ['bold' => true, 'size' => 10, 'name' => 'Bookman Old Style']);
                }

                // Data rows
                foreach ($data as $row) {
                    $tableRow = $table->addRow();
                    foreach ($headers as $header) {
                        $tableRow->addCell()->addText((string) ($row[$header] ?? ''), ['size' => 10, 'name' => 'Bookman Old Style']);
                    }
                }
            }

            $outputPath = 'document-exports/'.$fileName;
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save(Storage::disk('local')->path($outputPath));

            return [
                'success' => true,
                'file_path' => $outputPath,
                'errors' => [],
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'file_path' => null,
                'errors' => [['message' => $e->getMessage()]],
            ];
        }
    }

    /**
     * Get data for export module (reuse export collections).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getExportData(string $module, array $filters): array
    {
        return match ($module) {
            'siswa'         => $this->getSiswaData($filters),
            'hasil_ujian'   => $this->getHasilUjianData($filters),
            'rekap_nilai'   => $this->getRekapNilaiData($filters),
            'analisis_soal' => $this->getAnalisisSoalData($filters),
            default         => [],
        };
    }

    protected function getSiswaData(array $filters): array
    {
        $query = \App\Models\Student::with(['classroom', 'user']);
        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }
        return $query->get()->map(fn ($s) => [
            'nama' => $s->name,
            'nis' => $s->nis,
            'nisn' => $s->nisn ?? '-',
            'kelas' => $s->classroom?->name ?? '-',
            'jenis_kelamin' => $s->gender ?? '-',
            'username' => $s->user?->username ?? '-',
            'status' => $s->getStatusLabelAttribute(),
        ])->toArray();
    }

    protected function getHasilUjianData(array $filters): array
    {
        $query = \App\Models\ExamAttempt::with(['student.classroom'])
            ->whereNotNull('score')
            ->where('status', 'finished');
        if (!empty($filters['classroom_id'])) {
            $query->whereHas('student', function ($q) use ($filters) {
                $q->where('classroom_id', $filters['classroom_id']);
            });
        }
        return $query->get()->map(fn ($a) => [
            'nisn' => $a->student->nis ?? '-',
            'nama' => $a->student->name,
            'kelas' => $a->student->classroom?->name ?? '-',
            'mapel' => $a->examSchedule?->title ?? '-',
            'benar' => $a->correct_count ?? 0,
            'salah' => $a->wrong_count ?? 0,
            'nilai' => $a->score ?? 0,
            'status' => $a->status,
        ])->toArray();
    }

    protected function getRekapNilaiData(array $filters): array
    {
        $query = \App\Models\NilaiGuru::with(['student', 'subject', 'classroom']);
        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }
        if (!empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }
        return $query->get()->map(fn ($n) => [
            'nis' => $n->student->nis ?? '-',
            'nama' => $n->student->name ?? '-',
            'kelas' => $n->classroom?->name ?? '-',
            'mapel' => $n->subject->name ?? '-',
            'jenis' => ucfirst($n->jenis),
            'nilai' => $n->nilai,
        ])->toArray();
    }

    protected function getAnalisisSoalData(array $filters): array
    {
        $query = \App\Models\QuestionBank::with('subject');
        if (!empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }
        return $query->get()->map(fn ($b) => [
            'kode' => $b->kode ?? '-',
            'judul' => $b->judul,
            'mapel' => $b->subject->name ?? '-',
            'deskripsi' => $b->deskripsi ?? '-',
            'status' => $b->status,
        ])->toArray();
    }
}
