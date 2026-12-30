<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveiLaporanExport implements FromCollection, ShouldAutoSize, WithDefaultStyles, WithHeadings, WithStyles
{
    /**
     * @param  list<array<string, mixed>>  $laporan
     */
    public function __construct(
        private array $laporan,
        private string $jadwalTitle,
        private string $cakupan = 'Semua Kelas / Sekolah'
    ) {}

    public function headings(): array
    {
        return [
            'Jadwal',
            'Cakupan',
            'Bank Survei',
            'Jenis Survei',
            'No',
            'Dimensi / Aspek',
            'Arah Pernyataan',
            'Pernyataan',
            'Total Jawaban',
            'Indeks Rata-rata (1-4)',
            'Distribusi Jawaban',
        ];
    }

    public function collection(): Collection
    {
        $rows = [];
        foreach ($this->laporan as $rep) {
            $bankCode = (string) ($rep['bank']['code'] ?? '');
            $bankLabel = (string) ($rep['bank']['label'] ?? '');

            foreach ($rep['butir'] ?? [] as $b) {
                $distribusi = collect($b['opsi'] ?? [])
                    ->map(fn ($op) => "{$op['label']}: {$op['persen']}% ({$op['jumlah']})")
                    ->implode(' | ');

                $rows[] = [
                    $this->jadwalTitle,
                    $this->cakupan,
                    $bankCode,
                    $bankLabel,
                    $b['number'] ?? '',
                    $b['dimensi_label'] ?? '',
                    ($b['arah'] ?? 'positif') === 'negatif' ? 'Negatif (Reverse)' : 'Positif',
                    trim(strip_tags((string) ($b['content'] ?? ''))),
                    (int) ($b['total_jawaban'] ?? 0),
                    (int) ($b['total_jawaban'] ?? 0) > 0
                        ? (! empty($b['is_ya_tidak']) ? number_format((float) ($b['persen_ya'] ?? 0), 1).'% Ya' : number_format((float) ($b['rata_rata'] ?? 0), 2))
                        : '-',
                    $distribusi,
                ];
            }
        }

        return collect($rows);
    }

    public function defaultStyles(Style $defaultStyle): array
    {
        return [
            'font' => ['name' => 'Bookman Old Style', 'size' => 10],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
