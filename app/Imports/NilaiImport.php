<?php

namespace App\Imports;

use App\Models\NilaiGuru;
use App\Models\Student;
use App\Models\Subject;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;

class NilaiImport implements ToModel, WithHeadingRow, WithEvents
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $errors = [];

    public int $rowCount = 0;
    public int $successCount = 0;

    public function model(array $row)
    {
        $this->rowCount++;

        $r = array_change_key_case($row, CASE_LOWER);
        $get = function (string ...$keys) use ($r): string {
            foreach ($keys as $key) {
                if (isset($r[$key]) && $r[$key] !== null && $r[$key] !== '') {
                    return (string) $r[$key];
                }
            }
            return '';
        };

        $nis = trim($get('nis'));
        $mapelName = trim($get('mapel', 'mata pelajaran'));
        $jenis = trim($get('jenis') ?: 'akhir');
        $nilai = trim($get('nilai', 'skor', 'value'));

        if ($nis === '' || $mapelName === '' || $nilai === '') {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'nis/mapel/nilai', 'message' => 'NIS, mata pelajaran, dan nilai wajib diisi'];
            return null;
        }

        $student = Student::where('nis', $nis)->first();
        if (! $student) {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'nis', 'message' => 'Siswa dengan NIS '.$nis.' tidak ditemukan'];
            return null;
        }

        $subject = Subject::where('name', $mapelName)->first();
        if (! $subject) {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'mapel', 'message' => 'Mata pelajaran '.$mapelName.' tidak ditemukan'];
            return null;
        }

        $nilaiNumeric = (float) $nilai;
        if ($nilaiNumeric < 0 || $nilaiNumeric > 100) {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'nilai', 'message' => 'Nilai harus antara 0 dan 100'];
            return null;
        }

        $this->successCount++;

        $nilai = new NilaiGuru([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'classroom_id' => $student->classroom_id,
            'jenis' => in_array($jenis, ['proses', 'uts', 'uas', 'akhir'], true) ? $jenis : 'akhir',
            'nilai' => $nilaiNumeric,
        ]);
        $nilai->save();

        return $nilai;
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
                $this->errors = [];
            },
        ];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
