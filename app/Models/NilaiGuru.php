<?php

namespace App\Models;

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
        return $this->belongsTo(CapaianPembelajaran::class, 'tujuan_pembelajaran_id');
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
     * Format kalimat capaian kompetensi untuk e-Rapor Kemendikbud dalam 2 kolom terpisah
     * (maks. 300 karakter per kolom pada batas kata, menjaga huruf kapital akronim/istilah baku).
     *
     * @return array{tinggi: string, rendah: string}
     */
    public static function deskripsiTerpisah(
        ?string $tpTinggi,
        ?string $tpRendah,
        ?float $nilaiTinggi = null,
        ?float $nilaiRendah = null,
        float $kktp = 75.0,
        int $maxLen = 300,
    ): array {
        $rapikan = static function (?string $teks): string {
            $t = trim(preg_replace('/\s+/u', ' ', (string) ($teks ?? '')) ?? '');
            $t = rtrim($t, " \t\n\r\0\x0B.");
            if ($t === '') {
                return '';
            }
            // Buang awalan umum TP agar kalimat e-Rapor mengalir alami.
            $t = preg_replace('/^(?:peserta didik|siswa|murid)\s+(?:mampu|dapat|diharapkan\s+(?:mampu|dapat))\s+/iu', '', $t) ?? $t;
            $t = trim($t);
            if ($t === '') {
                return '';
            }
            // Hanya turunkan huruf pertama bila bukan akronim (mis. NKRI, UUD, H2O).
            $firstWord = strtok($t, ' ') ?: '';
            if (mb_strlen($firstWord) > 1 && ! preg_match('/^[A-Z0-9]{2,}$/', $firstWord)) {
                $t = mb_strtolower(mb_substr($t, 0, 1)).mb_substr($t, 1);
            }

            return $t;
        };

        $potong = static function (string $kalimat) use ($maxLen): string {
            $kalimat = trim($kalimat);
            if ($kalimat === '') {
                return '';
            }
            if (mb_strlen($kalimat) <= $maxLen) {
                return str_ends_with($kalimat, '.') ? $kalimat : $kalimat.'.';
            }
            $sub = mb_substr($kalimat, 0, $maxLen - 1);
            $lastSpace = mb_strrpos($sub, ' ');
            if ($lastSpace !== false && $lastSpace > 40) {
                $sub = mb_substr($sub, 0, $lastSpace);
            }

            return rtrim($sub, " ,;:-.").'.';
        };

        $tTinggi = $rapikan($tpTinggi);
        $tRendah = $rapikan($tpRendah);

        $tinggi = '';
        $rendah = '';

        // Bila hanya ada 1 TP atau seluruh nilai sama persis:
        $semuaSama = ($tTinggi !== '' && $tRendah !== '' && $tTinggi === $tRendah)
            || ($nilaiTinggi !== null && $nilaiRendah !== null && abs($nilaiTinggi - $nilaiRendah) < 0.001);

        if ($semuaSama && $tTinggi !== '') {
            if ($nilaiTinggi !== null && $nilaiTinggi < $kktp) {
                $rendah = $potong("Perlu bimbingan dalam {$tTinggi}");
            } else {
                $awalan = ($nilaiTinggi !== null && $nilaiTinggi >= 90)
                    ? 'Menunjukkan penguasaan yang sangat baik dalam '
                    : 'Menunjukkan penguasaan yang baik dalam ';
                $tinggi = $potong($awalan.$tTinggi);
            }

            return ['tinggi' => $tinggi, 'rendah' => $rendah];
        }

        if ($tTinggi !== '') {
            $awalan = ($nilaiTinggi !== null && $nilaiTinggi >= 90)
                ? 'Menunjukkan penguasaan yang sangat baik dalam '
                : (($nilaiTinggi === null || $nilaiTinggi >= $kktp)
                    ? 'Menunjukkan penguasaan yang baik dalam '
                    : 'Cukup mampu memahami ');
            $tinggi = $potong($awalan.$tTinggi);
        }

        if ($tRendah !== '' && $tRendah !== $tTinggi) {
            if ($nilaiRendah !== null && $nilaiRendah < $kktp) {
                $rendah = $potong("Perlu bimbingan dalam {$tRendah}");
            } else {
                $rendah = $potong("Perlu penguatan lebih lanjut dalam {$tRendah}");
            }
        }

        return ['tinggi' => $tinggi, 'rendah' => $rendah];
    }

    /**
     * Rangkuman capaian: kalimat untuk TP tertinggi dan terendah. Bagian yang tidak punya
     * data formatif dilewati, bukan ditulis dengan nama kosong.
     */
    public static function deskripsi(string $namaSiswa, ?string $tpTinggi, ?string $tpRendah, float $nilai): string
    {
        $hasil = self::deskripsiTerpisah($tpTinggi, $tpRendah, $nilai, null);
        $bagian = array_filter([
            $hasil['tinggi'] !== '' ? "Ananda {$namaSiswa} ".lcfirst($hasil['tinggi']) : '',
            $hasil['rendah'] !== '' ? "Ananda {$namaSiswa} ".lcfirst($hasil['rendah']) : '',
        ]);

        return $bagian === [] ? '' : implode("\n", $bagian);
    }
}
