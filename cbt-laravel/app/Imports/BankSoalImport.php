<?php

namespace App\Imports;

use App\Models\QuestionBank;
use App\Models\Subject;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;

class BankSoalImport implements ToModel, WithHeadingRow, WithEvents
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

        $judul = trim($get('judul', 'judul bank soal'));
        $kode = trim($get('kode'));
        $mapelName = trim($get('mapel', 'mata pelajaran'));
        $deskripsi = trim($get('deskripsi'));
        $status = trim($get('status') ?: 'draft');

        if ($judul === '' || $kode === '') {
            $this->errors[] = ['row' => $this->rowCount, 'field' => 'judul/kode', 'message' => 'Judul dan kode bank soal wajib diisi'];
            return null;
        }

        $subjectId = null;
        if ($mapelName !== '') {
            $subject = Subject::where('name', $mapelName)->first();
            if ($subject) {
                $subjectId = $subject->id;
            }
        }

        $this->successCount++;

        $bank = new QuestionBank([
            'judul' => $judul,
            'kode' => $kode,
            'mapel_id' => $subjectId,
            'deskripsi' => $deskripsi ?: null,
            'status' => $status ?: 'draft',
        ]);
        $bank->save();

        return $bank;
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
