<?php

namespace App\Models;

use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku nilai guru: formatif per Tujuan Pembelajaran, sumatif (STS/SAS), dan nilai rapor.
 */
class NilaiGuru extends Model
{
    use HasFactory;

    public const JENIS = ['proses', 'sts', 'sas', 'akhir'];

    protected $table = 'nilai_guru';

    protected $fillable = [
        'teacher_id',
        'student_id',
        'subject_id',
        'classroom_id',
        'academic_year_id',
        'academic_semester_id',
        'jenis',
        'tujuan_pembelajaran_id',
        'exam_result_id',
        'nilai',
        'bobot_proses',
        'bobot_sts',
        'bobot_sas',
        'bobot_praktik',
        'predikat',
        'deskripsi',
        'sumber',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
        'bobot_proses' => 'integer',
        'bobot_sts' => 'integer',
        'bobot_sas' => 'integer',
        'bobot_praktik' => 'integer',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function capaian(): BelongsTo
    {
        // Tanpa global scope: baris master CP harus tetap resolve (541 rujukan
        // existing menunjuk master, lihat docs/ANALISIS_REKOMENDASI_MODUL_TP.md §4 F2).
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePer(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis', $jenis);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePeriode(Builder $query, int $tahunId, int $semesterId): Builder
    {
        return $query->where('academic_year_id', $tahunId)
            ->where('academic_semester_id', $semesterId);
    }

    /**
     * Predikat Kurikulum Merdeka dengan ambang CI4 (NilaiModel::getPredikat).
     *
     * @return array{huruf: string, label: string, warna: string}
     */
    public static function predikat(float $nilai): array
    {
        if ($nilai >= 90) {
            return ['huruf' => 'A', 'label' => 'Sangat Baik', 'warna' => 'primary'];
        }
        if ($nilai >= 80) {
            return ['huruf' => 'B', 'label' => 'Baik', 'warna' => 'success'];
        }
        if ($nilai >= 70) {
            return ['huruf' => 'C', 'label' => 'Cukup', 'warna' => 'warning'];
        }

        return ['huruf' => 'D', 'label' => 'Perlu Bimbingan', 'warna' => 'danger'];
    }

    /**
     * Rangkuman capaian: kalimat untuk TP tertinggi dan terendah. Bagian yang tidak punya
     * data formatif dilewati, bukan ditulis dengan nama kosong.
     */
    public static function deskripsi(string $namaSiswa, ?string $tpTinggi, ?string $tpRendah, float $nilai): string
    {
        $huruf = self::predikat($nilai)['huruf'];

        $bagian = [];

        if ($tpTinggi !== null && $tpTinggi !== '') {
            $bagian[] = match ($huruf) {
                'A' => "Ananda {$namaSiswa} menunjukkan penguasaan yang sangat baik dan konsisten dalam ".mb_strtolower($tpTinggi),
                'B' => "Ananda {$namaSiswa} menunjukkan penguasaan yang baik dalam ".mb_strtolower($tpTinggi),
                'C' => "Ananda {$namaSiswa} cukup mampu memahami ".mb_strtolower($tpTinggi),
                default => "Ananda {$namaSiswa} sudah mulai memahami ".mb_strtolower($tpTinggi),
            };
        }

        if ($tpRendah !== null && $tpRendah !== '' && $tpRendah !== $tpTinggi) {
            $bagian[] = match ($huruf) {
                'A' => "Ananda {$namaSiswa} tetap perlu memperdalam ".mb_strtolower($tpRendah),
                'B' => "Ananda {$namaSiswa} perlu latihan lebih pada ".mb_strtolower($tpRendah),
                'C' => "Ananda {$namaSiswa} perlu bimbingan intensif pada ".mb_strtolower($tpRendah),
                default => "Ananda {$namaSiswa} perlu pendampingan khusus pada ".mb_strtolower($tpRendah),
            };
        }

        return $bagian === [] ? '' : implode("\n", $bagian);
    }
}
