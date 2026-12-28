<?php

namespace App\Actions\Nilai;

use App\Models\NilaiGuru;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\NilaiGuruService;
use InvalidArgumentException;

/**
 * Simpan pembobotan + nilai akhir rapor — padanan Guru\Nilai::saveAkhir dan saveBobot.
 *
 * Rerata formatif TIDAK dibaca dari POST. CI4 memakai angka yang dikirim browser sebagai
 * pembilang, sehingga nilai rapor bisa diubah tanpa menyentuh buku nilai; di sini formatif,
 * STS, dan praktik dihitung ulang dari ledger dan yang boleh dipilih guru hanya bobotnya.
 */
class SimpanNilaiAkhirAction extends AksiNilaiGuru
{
    /**
     * @param  array{subject_id?:mixed, classroom_id?:mixed, bobot?:array<string, mixed>, nilai_sas?:array<int|string, mixed>}  $input
     */
    public function execute(Teacher $guru, array $input): int
    {
        $subjectId = (int) ($input['subject_id'] ?? 0);
        $classroomId = (int) ($input['classroom_id'] ?? 0);

        $this->pastikanPenugasan($guru, $subjectId, $classroomId);

        $bobot = $this->bobot((array) ($input['bobot'] ?? []));
        $periode = $this->periode();

        if (\Illuminate\Support\Facades\Schema::hasTable('nilai_bobot')) {
            \Illuminate\Support\Facades\DB::table('nilai_bobot')->updateOrInsert(
                [
                    'subject_id' => $subjectId,
                    'classroom_id' => $classroomId,
                    'academic_year_id' => $periode['tahun'],
                    'academic_semester_id' => $periode['semester'],
                ],
                [
                    'teacher_id' => $guru->id,
                    'bobot_proses' => $bobot['proses'],
                    'bobot_sts' => $bobot['sts'],
                    'bobot_sas' => $bobot['sas'],
                    'bobot_praktik' => $bobot['praktik'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $terima = $this->siswaKelas($classroomId, (array) ($input['nilai_sas'] ?? []));

        foreach ($terima as $studentId => $mentah) {
            $nilai = $this->angka('Nilai SAS', $mentah);

            $key = $this->kunci($studentId, $subjectId, $classroomId, $periode, 'sas');

            if ($nilai === null) {
                NilaiGuru::query()->where($key)->delete();

                continue;
            }

            NilaiGuru::query()->updateOrCreate($key, [
                'teacher_id' => $guru->id,
                'nilai' => $nilai,
                'sumber' => 'manual',
                'exam_result_id' => null,
            ]);
        }

        return $this->tulisAkhir($guru, $subjectId, $classroomId, $periode, $bobot);
    }

    /**
     * @param  array{tahun: int, semester: int}  $periode
     * @param  array<string, int>  $bobot
     */
    private function tulisAkhir(Teacher $guru, int $subjectId, int $classroomId, array $periode, array $bobot): int
    {
        $tersimpan = 0;

        foreach ($this->nilai->rekap($subjectId, $classroomId, $periode['tahun'], $periode['semester'], $bobot) as $baris) {
            /** @var Student $siswa */
            $siswa = $baris['siswa'];
            $na = $baris['nilai_akhir'];

            $key = $this->kunci((int) $siswa->id, $subjectId, $classroomId, $periode, 'akhir');

            if ($na === null) {
                NilaiGuru::query()->where($key)->delete();

                continue;
            }

            NilaiGuru::query()->updateOrCreate($key, [
                'teacher_id' => $guru->id,
                'nilai' => $na,
                'sumber' => 'manual',
                'predikat' => $baris['predikat']['huruf'],
                'deskripsi' => $this->deskripsi($siswa->name, $baris['tertinggi'], $baris['terendah'], $na),
            ] + $this->kolomBobot($bobot));

            $tersimpan++;
        }

        return $tersimpan;
    }

    private function deskripsi(string $nama, ?string $tertinggi, ?string $terendah, float $nilai): ?string
    {
        $teks = NilaiGuru::deskripsi($nama, $tertinggi, $terendah, $nilai);

        return $teks === '' ? null : $teks;
    }

    /**
     * @return array<string, int>
     */
    private function kolomBobot(array $bobot): array
    {
        return [
            'bobot_proses' => $bobot['proses'],
            'bobot_sts' => $bobot['sts'],
            'bobot_sas' => $bobot['sas'],
            'bobot_praktik' => $bobot['praktik'],
        ];
    }

    /**
     * Bobot harus penuh 100 supaya nilai akhir tidak diam-diam terkali.
     *
     * @param  array<string, mixed>  $mentah
     * @return array<string, int>
     */
    private function bobot(array $mentah): array
    {
        if ($mentah === []) {
            return NilaiGuruService::BOBOT_DEFAULT;
        }

        $bobot = [];

        foreach (['proses', 'sts', 'sas', 'praktik'] as $jenis) {
            $nilai = $mentah[$jenis] ?? null;

            if ($nilai === null || $nilai === '') {
                throw new InvalidArgumentException("Bobot {$jenis} wajib diisi.");
            }

            if (! is_numeric($nilai) || (int) $nilai < 0 || (int) $nilai > 100) {
                throw new InvalidArgumentException("Bobot {$jenis} harus angka 0–100.");
            }

            $bobot[$jenis] = (int) $nilai;
        }

        if (array_sum($bobot) !== 100) {
            throw new InvalidArgumentException('Total bobot harus 100 (sekarang '.array_sum($bobot).').');
        }

        return $bobot;
    }

    /**
     * @param  array{tahun: int, semester: int}  $periode
     * @return array<string, mixed>
     */
    private function kunci(int $studentId, int $subjectId, int $classroomId, array $periode, string $jenis): array
    {
        return [
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'classroom_id' => $classroomId,
            'academic_year_id' => $periode['tahun'],
            'academic_semester_id' => $periode['semester'],
            'jenis' => $jenis,
            'tujuan_pembelajaran_id' => 0,
        ];
    }
}
