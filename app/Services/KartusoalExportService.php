<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Layanan ekspor Kartu Soal & Kisi-kisi ke PDF (DomPDF) dan Word (.docx via PhpWord).
 */
class KartusoalExportService
{
    /**
     * Unduh Kisi-kisi & Kartu Soal lengkap dalam format PDF (DomPDF).
     *
     * @param  Collection<int, KartusoalItem>  $items
     */
    public function downloadPdf(Kartusoal $kartu, AppSetting $setting, Collection $items): Response
    {
        $pdf = Pdf::loadView('cbt.kartusoal.print_pdf', [
            'kartu' => $kartu,
            'setting' => $setting,
            'items' => $items,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        $filename = $this->safeFilename($kartu->judul ?: 'kartu-soal', 'pdf');

        return $pdf->download($filename);
    }

    /**
     * Unduh Kartu Soal paket tertentu dalam format PDF (DomPDF).
     *
     * @param  Collection<int, KartusoalItem>  $items
     * @param  array<string, mixed>  $bank
     */
    public function downloadPdfPaket(
        Kartusoal $kartu,
        AppSetting $setting,
        Collection $items,
        array $bank,
        string $paket_letter,
        string $paket_label
    ): Response {
        $pdf = Pdf::loadView('cbt.kartusoal.print_pdf_paket', [
            'kartu' => $kartu,
            'setting' => $setting,
            'items' => $items,
            'bank' => $bank,
            'paket_letter' => $paket_letter,
            'paket_label' => $paket_label,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        $filename = $this->safeFilename(($kartu->judul ?: 'kartu-soal').'-paket-'.$paket_letter, 'pdf');

        return $pdf->download($filename);
    }

    /**
     * Unduh Kisi-kisi & Kartu Soal dalam format Word (.docx via PhpWord).
     *
     * @param  Collection<int, KartusoalItem>  $items
     */
    public function downloadWord(Kartusoal $kartu, AppSetting $setting, Collection $items): StreamedResponse
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 900,
            'marginRight' => 900,
        ]);

        // Kop Sekolah
        $schoolName = $setting->school_name ?? 'Sekolah';
        $section->addText(mb_strtoupper($schoolName), ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText('KISI-KISI & KARTU SOAL', ['bold' => true, 'size' => 12], ['alignment' => Jc::CENTER]);
        $section->addText($kartu->judul ?? 'Untitled', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        // Tabel Identitas
        $metaTable = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
        $metaRows = [
            ['Mata Pelajaran', $kartu->subject?->name ?? '-'],
            ['Tingkat / Kelas', $kartu->level ? 'Kelas '.$kartu->level : '-'],
            ['Jenis Ujian', $kartu->examType?->name ?? '-'],
            ['Tahun Pelajaran', $kartu->academicYear?->name ?? ($kartu->academicYear?->year ?? '-')],
            ['Semester', $kartu->academicSemester?->semester ? ucfirst($kartu->academicSemester->semester) : '-'],
            ['Penyusun', $kartu->teacher?->name ?? ($kartu->creator?->name ?? '-')],
            ['Status', strtoupper((string) ($kartu->status ?? 'draft'))],
        ];

        foreach ($metaRows as [$label, $value]) {
            $row = $metaTable->addRow();
            $row->addCell(2400)->addText($label, ['bold' => true, 'size' => 10]);
            $row->addCell(300)->addText(':', ['size' => 10]);
            $row->addCell(6500)->addText((string) $value, ['size' => 10]);
        }

        $section->addTextBreak(1);
        $section->addText('A. KISI-KISI PENULISAN SOAL', ['bold' => true, 'size' => 11]);

        $gridStyle = ['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 60];
        $headerCellStyle = ['bgColor' => 'E8E8E8'];
        $headerFont = ['bold' => true, 'size' => 9];
        $cellFont = ['size' => 9];

        $kisiTable = $section->addTable($gridStyle);
        $kisiHeader = $kisiTable->addRow();
        $kisiCols = [
            ['No', 550],
            ['Tujuan Pembelajaran / CP', 2300],
            ['Materi Pokok', 1700],
            ['Indikator Soal', 2400],
            ['Level', 750],
            ['Bentuk', 850],
            ['No. Soal', 750],
        ];
        foreach ($kisiCols as [$colTitle, $colWidth]) {
            $kisiHeader->addCell($colWidth, $headerCellStyle)->addText($colTitle, $headerFont, ['alignment' => Jc::CENTER]);
        }

        if ($items->isEmpty()) {
            $emptyRow = $kisiTable->addRow();
            $emptyRow->addCell(9300, ['gridSpan' => 7])->addText('Belum ada butir soal pada kartu ini.', $cellFont, ['alignment' => Jc::CENTER]);
        } else {
            foreach ($items as $idx => $item) {
                $tpText = $this->resolveTpText($item);
                $materi = $item->materi ?: ($item->tujuanPembelajaran?->materi_pokok ?? '-');
                $indikator = $item->indikator_soal ?: '-';
                $level = $item->level_kognitif ?: ($item->tujuanPembelajaran?->level_kognitif ?? '-');
                $bentuk = $this->resolveJenisLabel($item);
                $nomor = (string) ($item->nomor ?: ($idx + 1));

                $r = $kisiTable->addRow();
                $r->addCell(550)->addText((string) ($idx + 1), $cellFont, ['alignment' => Jc::CENTER]);
                $r->addCell(2300)->addText($tpText, $cellFont);
                $r->addCell(1700)->addText($materi, $cellFont);
                $r->addCell(2400)->addText($indikator, $cellFont);
                $r->addCell(750)->addText($level, $cellFont, ['alignment' => Jc::CENTER]);
                $r->addCell(850)->addText($bentuk, $cellFont, ['alignment' => Jc::CENTER]);
                $r->addCell(750)->addText($nomor, $cellFont, ['alignment' => Jc::CENTER]);
            }

            $section->addPageBreak();
            $section->addText('B. KARTU SOAL', ['bold' => true, 'size' => 11]);
            $section->addTextBreak(1);

            foreach ($items as $idx => $item) {
                $noItem = (string) ($item->nomor ?: ($idx + 1));
                $bentuk = $this->resolveJenisLabel($item);
                $tpText = $this->resolveTpText($item);
                $materi = $item->materi ?: ($item->tujuanPembelajaran?->materi_pokok ?? '-');
                $indikator = $item->indikator_soal ?: '-';
                $level = $item->level_kognitif ?: ($item->tujuanPembelajaran?->level_kognitif ?? '-');

                $cardTable = $section->addTable($gridStyle);

                // Baris judul kartu
                $titleRow = $cardTable->addRow();
                $titleRow->addCell(9300, ['gridSpan' => 2, 'bgColor' => 'F2F2F2'])
                    ->addText("KARTU SOAL NOMOR {$noItem} ({$bentuk})", ['bold' => true, 'size' => 10]);

                // Baris isi: Kiri metadata, Kanan butir soal
                $bodyRow = $cardTable->addRow();
                $leftCell = $bodyRow->addCell(3500);
                $leftCell->addText('Tujuan Pembelajaran:', ['bold' => true, 'size' => 9]);
                $leftCell->addText($tpText, $cellFont);
                $leftCell->addText('Materi:', ['bold' => true, 'size' => 9]);
                $leftCell->addText($materi, $cellFont);
                $leftCell->addText('Indikator Soal:', ['bold' => true, 'size' => 9]);
                $leftCell->addText($indikator, $cellFont);
                $leftCell->addText("Level Kognitif: {$level}", ['bold' => true, 'size' => 9]);
                if (! empty($item->estimated_minutes)) {
                    $leftCell->addText("Estimasi Waktu: {$item->estimated_minutes} menit", $cellFont);
                }

                $rightCell = $bodyRow->addCell(5800);
                $soal = $item->asQuestion();
                $rightCell->addText('Rumusan Butir Soal:', ['bold' => true, 'size' => 9]);
                $soalText = $this->htmlToPlainText($soal?->content ?? $item->butir_soal ?? '-');
                foreach (explode("\n", $soalText) as $line) {
                    $rightCell->addText($line, ['size' => 10]);
                }

                $options = $soal?->options;
                if (is_array($options) && $options !== []) {
                    $rightCell->addTextBreak(1);
                    foreach ($options as $optKey => $optVal) {
                        $optClean = $this->htmlToPlainText(is_string($optVal) ? $optVal : json_encode($optVal));
                        $rightCell->addText("{$optKey}. {$optClean}", $cellFont);
                    }
                }

                $answerKey = $soal?->answer_key;
                if ($answerKey !== null && $answerKey !== '' && $answerKey !== []) {
                    $kunciStr = is_array($answerKey) ? implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $answerKey)) : (string) $answerKey;
                    $rightCell->addTextBreak(1);
                    $rightCell->addText("Kunci Jawaban: {$kunciStr}", ['bold' => true, 'size' => 9]);
                }

                if (! empty($item->pembahasan)) {
                    $rightCell->addText('Pembahasan: '.$this->htmlToPlainText($item->pembahasan), $cellFont);
                }

                $section->addTextBreak(1);
            }
        }

        $filename = $this->safeFilename($kartu->judul ?: 'kartu-soal', 'docx');
        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    protected function resolveTpText(KartusoalItem $item): string
    {
        $tp = $item->tujuanPembelajaran;
        if (! $tp) {
            return '-';
        }

        $kode = trim((string) ($tp->kode ?? ''));
        $desc = trim((string) ($tp->deskripsi ?? ''));

        return $kode !== '' ? "[{$kode}] {$desc}" : ($desc !== '' ? $desc : '-');
    }

    protected function resolveJenisLabel(KartusoalItem $item): string
    {
        $type = strtolower((string) ($item->soal?->question_type?->value ?? $item->resolved_question_type ?? $item->question_type ?? 'pg'));

        return match ($type) {
            'pg' => 'Pilihan Ganda',
            'pgk' => 'PG Kompleks',
            'pgkk' => 'PGK Benar/Salah',
            'jodohkan' => 'Menjodohkan',
            'isian' => 'Isian Singkat',
            'esai' => 'Uraian / Esai',
            'urutan' => 'Urutan',
            'cloze' => 'Isian Rumpang',
            default => strtoupper($type),
        };
    }

    protected function htmlToPlainText(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '-';
        }

        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\/\s*(p|div|li|tr|h[1-6])\s*>/i', "\n", (string) $text);
        $text = strip_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim((string) $text);
    }

    protected function safeFilename(string $base, string $ext): string
    {
        $slug = Str::slug($base);

        return ($slug !== '' ? $slug : 'kartu-soal').'.'.$ext;
    }
}
