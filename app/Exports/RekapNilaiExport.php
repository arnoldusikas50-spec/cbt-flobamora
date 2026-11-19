<?php

namespace App\Exports;

use App\Models\NilaiGuru;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterExport;

class RekapNilaiExport implements FromCollection, WithHeadings, WithEvents
{
    protected array $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = NilaiGuru::with(['student', 'subject', 'classroom']);

        if (!empty($this->filters['classroom_id'])) {
            $query->where('classroom_id', $this->filters['classroom_id']);
        }

        if (!empty($this->filters['subject_id'])) {
            $query->where('subject_id', $this->filters['subject_id']);
        }

        if (!empty($this->filters['jenis'])) {
            $query->where('jenis', $this->filters['jenis']);
        }

        return $query->get()->map(function ($nilai) {
            return [
                'id' => $nilai->id,
                'nis' => $nilai->student->nis ?? '-',
                'nama' => $nilai->student->name ?? '-',
                'kelas' => $nilai->classroom?->name ?? '-',
                'mapel' => $nilai->subject->name ?? '-',
                'jenis' => ucfirst($nilai->jenis),
                'nilai' => $nilai->nilai,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Mata Pelajaran',
            'Jenis Penilaian',
            'Nilai',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterExport::class => function (AfterExport $event) {
                // Export completed
            },
        ];
    }
}
