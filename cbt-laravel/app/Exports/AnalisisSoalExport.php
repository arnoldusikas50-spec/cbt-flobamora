<?php

namespace App\Exports;

use App\Models\QuestionBank;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterExport;

class AnalisisSoalExport implements FromCollection, WithHeadings, WithEvents
{
    protected array $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = QuestionBank::with('subject');

        if (!empty($this->filters['subject_id'])) {
            $query->where('subject_id', $this->filters['subject_id']);
        }

        return $query->get()->map(function ($bank) {
            return [
                'id' => $bank->id,
                'kode' => $bank->kode ?? '-',
                'judul' => $bank->judul,
                'mapel' => $bank->subject->name ?? '-',
                'deskripsi' => $bank->deskripsi ?? '-',
                'status' => $bank->status,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Kode',
            'Judul Bank Soal',
            'Mata Pelajaran',
            'Deskripsi',
            'Status',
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
