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
            'marginTop' => 1000,
            'marginBottom' => 1000,
            'marginLeft' => 900,
            'marginRight' => 900,
        ]);

        // Header/footer pada setiap halaman: kop ringkas + nomor halaman.
        $header = $section->addHeader();
        $header->addText(mb_strtoupper($setting->namaSekolah()), ['bold' => true, 'size' => 8], ['alignment' => Jc::CENTER]);
        $header->addText(($kartu->judul ?? 'Naskah Soal').' — '.($kartu->subject?->name ?? ''), ['size' => 8], ['alignment' => Jc::CENTER]);

        $footer = $section->addFooter();
        $footer->addPreserveText('Halaman {PAGE} dari {NUMPAGES}', ['size' => 9], ['alignment' => Jc::CENTER]);

        $schoolName = $setting->namaSekolah();
        $npsn = $setting->npsn;

        // ── Kop resmi ──────────────────────────────────────────────
        $section->addText(mb_strtoupper($schoolName), ['bold' => true, 'size' => 14], ['alignment' => Jc::CENTER]);
        if ($npsn) {
            $section->addText('NPSN '.trim((string) $npsn), ['size' => 9], ['alignment' => Jc::CENTER]);
        }
        $section->addText(mb_strtoupper($kartu->examType?->name ?? 'UJIAN'), ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText($kartu->judul ?? 'Naskah Soal', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER]);
        $section->addText('TAHUN PELAJARAN '.strtoupper((string) ($kartu->academicYear?->year ?? $kartu->academicYear?->name ?? '-')), ['size' => 10], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        // ── Tabel identitas ────────────────────────────────────────
        $metaTable = $section->addTable(['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 40]);
        $metaRows = [
            ['Mata Pelajaran', $kartu->subject?->name ?? '-'],
            ['Kelas / Level', $kartu->level ? 'Kelas '.$kartu->level : '-'],
            ['Jumlah Soal', (string) $items->count().' butir'],
            ['Jenis Ujian', $kartu->examType?->name ?? '-'],
            ['Semester', $kartu->academicSemester?->semester ? ucfirst($kartu->academicSemester->semester) : '-'],
            ['Penyusun', $kartu->teacher?->name ?? ($kartu->creator?->name ?? '-')],
        ];
        foreach ($metaRows as [$label, $value]) {
            $row = $metaTable->addRow();
            $row->addCell(2400)->addText($label, ['bold' => true, 'size' => 10]);
            $row->addCell(300)->addText(':', ['size' => 10]);
            $row->addCell(6600)->addText((string) $value, ['size' => 10]);
        }

        $section->addTextBreak(1);
        $section->addText('PETUNJUK UMUM', ['bold' => true, 'size' => 11]);
        $section->addText('1. Berdoalah sebelum mengerjakan soal.', ['size' => 10]);
        $section->addText('2. Periksa kembali kelengkapan berkas soal sebelum mulai mengerjakan.', ['size' => 10]);
        $section->addText('3. Kerjakan soal dengan teliti dan baca setiap butir pertanyaan lebih dari satu kali.', ['size' => 10]);
        $section->addText('4. Pilihlah satu jawaban yang paling tepat untuk soal pilihan ganda.', ['size' => 10]);
        $section->addText('5. Kerjakan soal uraian/isian pada lembar jawaban yang tersedia.', ['size' => 10]);
        $section->addText('6. Periksa kembali jawaban Anda sebelum waktu habis.', ['size' => 10]);
        $section->addTextBreak(1);

        // ── Butir soal bernomor ────────────────────────────────────
        $letters = range('A', 'Z');
        foreach ($items as $idx => $item) {
            $noItem = $item->nomor ?: ($idx + 1);
            $bentuk = $this->resolveJenisLabel($item);
            $soal = $item->asQuestion();
            $soalText = $this->htmlToPlainText($soal?->content ?? $item->butir_soal ?? '-');
            $options = $soal?->options;
            $isPg = is_array($options) && $options !== [];

            $questionTable = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
            $qRow = $questionTable->addRow();
            $qCell = $qRow->addCell(9300);

            $qCell->addText("{$noItem}. {$soalText}", ['size' => 11]);

            if ($isPg) {
                $qCell->addTextBreak(1);
                foreach (array_values($options) as $oi => $optVal) {
                    $optClean = $this->htmlToPlainText(is_string($optVal) ? $optVal : json_encode($optVal));
                    $qCell->addText(($letters[$oi] ?? ($oi + 1)).'. '.$optClean, ['size' => 11]);
                }
            } else {
                $qCell->addText('('.$bentuk.')', ['size' => 9, 'italic' => true]);
            }

            $section->addTextBreak(1);
        }

        // ── Blok tanda tangan ──────────────────────────────────────
        $section->addPageBreak();
        $ttdTable = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
        $ttdRow = $ttdTable->addRow();

        $left = $ttdRow->addCell(4650);
        $left->addText(strtoupper($setting->city ?: 'Tempat').', '.now()->translatedFormat('d F Y'), ['size' => 10]);
        $left->addText('Peserta Didik,', ['size' => 10]);
        $left->addTextBreak(5);
        $left->addText(' '.str_repeat('_', 30), ['size' => 10]);
        $left->addText('NIS / NIP', ['size' => 9]);

        $right = $ttdRow->addCell(4650);
        $right->addText(strtoupper($setting->city ?: 'Tempat').', '.now()->translatedFormat('d F Y'), ['size' => 10]);
        $right->addText('Pengawas Ujian,', ['size' => 10]);
        $right->addTextBreak(5);
        $right->addText(' '.str_repeat('_', 30), ['size' => 10]);
        $right->addText(($setting->headmaster_name ?: 'Nama Pengawas').' '.($setting->headmaster_nip ? 'NIP. '.$setting->headmaster_nip : ''), ['size' => 9]);

        // ── Kunci jawaban (halaman khusus, untuk panitia) ──────────
        $section->addPageBreak();
        $section->addText('KUNCI JAWABAN', ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addText($kartu->judul ?? '', ['size' => 10], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $kunciTable = $section->addTable(['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50]);
        $kHeader = $kunciTable->addRow();
        $kHeader->addCell(1500, ['bgColor' => 'E8E8E8'])->addText('No', ['bold' => true, 'size' => 9], ['alignment' => Jc::CENTER]);
        $kHeader->addCell(7800, ['bgColor' => 'E8E8E8'])->addText('Kunci Jawaban', ['bold' => true, 'size' => 9]);

        foreach ($items as $idx => $item) {
            $soal = $item->asQuestion();
            $key = $soal?->answer_key;
            $keyStr = '';
            if (is_array($key) && $key !== []) {
                $vals = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $key);
                // Petakan indeks numerik ke huruf opsi bila PG.
                $options = $soal?->options;
                if (is_array($options) && $options !== []) {
                    $lettersMap = range('A', 'Z');
                    $vals = array_map(function ($v) use ($lettersMap) {
                        return is_numeric($v) ? ($lettersMap[(int) $v] ?? $v) : $v;
                    }, $vals);
                }
                $keyStr = implode(', ', $vals);
            } elseif ($key !== null && $key !== '') {
                $keyStr = (string) $key;
            }

            $kRow = $kunciTable->addRow();
            $kRow->addCell(1500)->addText((string) ($item->nomor ?: ($idx + 1)), ['size' => 9], ['alignment' => Jc::CENTER]);
            $kRow->addCell(7800)->addText($keyStr !== '' ? $keyStr : '-', ['size' => 9]);
        }

        $filename = $this->safeFilename(($kartu->judul ?: 'kartu-soal').'-naskah', 'docx');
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
