<?php

namespace App\Exports;

use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterExport;

class SiswaExport implements FromCollection, WithHeadings, WithEvents
{
    protected array $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Student::with(['classroom', 'user']);

        if (!empty($this->filters['classroom_id'])) {
            $query->where('classroom_id', $this->filters['classroom_id']);
        }

        if (!empty($this->filters['search'])) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->filters['search'].'%')
                  ->orWhere('nis', 'like', '%'.$this->filters['search'].'%');
            });
        }

        return $query->get()->map(function ($student) {
            return [
                'id' => $student->id,
                'nama' => $student->name,
                'nis' => $student->nis,
                'nisn' => $student->nisn ?? '-',
                'kelas' => $student->classroom?->name ?? '-',
                'jenis_kelamin' => $student->gender ?? '-',
                'username' => $student->user?->username ?? '-',
                'status' => $student->getStatusLabelAttribute(),
                'is_active' => $student->is_active ? 'Aktif' : 'Tidak Aktif',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Lengkap',
            'NIS',
            'NISN',
            'Kelas',
            'Jenis Kelamin',
            'Username',
            'Status',
            'Status Aktif',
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
