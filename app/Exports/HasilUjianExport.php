<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterExport;

class HasilUjianExport implements FromCollection, WithHeadings, WithEvents
{
    protected array $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = ExamAttempt::with(['student.classroom', 'student.user'])
            ->whereNotNull('score')
            ->where('status', 'finished');

        if (!empty($this->filters['classroom_id'])) {
            $query->whereHas('student', function ($q) {
                $q->where('classroom_id', $this->filters['classroom_id']);
            });
        }

        if (!empty($this->filters['schedule_id'])) {
            $query->where('exam_schedule_id', $this->filters['schedule_id']);
        }

        if (!empty($this->filters['search'])) {
            $query->whereHas('student', function ($q) {
                $q->where('name', 'like', '%'.$this->filters['search'].'%')
                  ->orWhere('nis', 'like', '%'.$this->filters['search'].'%');
            });
        }

        return $query->get()->map(function ($attempt) {
            $benar = $attempt->correct_count ?? 0;
            $salah = $attempt->wrong_count ?? 0;
            $total = $benar + $salah;

            return [
                'id' => $attempt->id,
                'nisn' => $attempt->student->nis ?? '-',
                'nama' => $attempt->student->name,
                'kelas' => $attempt->student->classroom?->name ?? '-',
                'mapel' => $attempt->examSchedule?->title ?? '-',
                'benar' => $benar,
                'salah' => $salah,
                'nilai' => $attempt->score ?? 0,
                'status' => $attempt->status,
                'tanggal_selesai' => $attempt->finished_at?->format('Y-m-d H:i:s') ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'NISN',
            'Nama',
            'Kelas',
            'Mata Pelajaran',
            'Benar',
            'Salah',
            'Nilai',
            'Status',
            'Tanggal Selesai',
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
