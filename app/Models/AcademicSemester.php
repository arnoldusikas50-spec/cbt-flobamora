<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSemester extends Model
{
    use HasFactory;

    /** Satu kalimat untuk semua jalur tulis; sebelumnya hanya duplikasi kartu soal yang memeriksanya. */
    public const PESAN_TIDAK_SELARAS = 'Semester tidak termasuk tahun ajaran yang dipilih.';

    protected $fillable = [
        'academic_year_id',
        'semester',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function nilaiGuru(): HasMany
    {
        return $this->hasMany(NilaiGuru::class, 'academic_semester_id');
    }

    public function capaianPembelajaran(): HasMany
    {
        return $this->hasMany(CapaianPembelajaran::class, 'academic_semester_id');
    }

    /**
     * Kolom periode di banyak modul nullable/0-sentinel dan tidak ber-FK, jadi pasangan
     * tahun–semester hanya bisa ditegakkan di sini. Salah satu kosong berarti "belum
     * dipilih" dan tidak dianggap bertentangan.
     */
    public static function selarasDenganTahun(mixed $tahunId, mixed $semesterId): bool
    {
        $tahun = (int) $tahunId;
        $semester = (int) $semesterId;

        if ($tahun <= 0 || $semester <= 0) {
            return true;
        }

        return self::tahunDariSemester($semester) === $tahun;
    }

    public static function tahunDariSemester(mixed $semesterId): ?int
    {
        $id = (int) $semesterId;

        if ($id <= 0) {
            return null;
        }

        $tahun = self::query()->whereKey($id)->value('academic_year_id');

        return $tahun === null ? null : (int) $tahun;
    }

    /**
     * Dua bendera is_active bisa saling bertentangan, jadi tahun aktif dibaca dari FK
     * semester aktif; bendera tahun hanya cadangan bila belum ada semester aktif.
     *
     * @return array{tahun: int, semester: int}
     */
    public static function periodeAktif(): array
    {
        $semester = (int) self::query()->where('is_active', true)->value('id');
        $tahun = self::tahunDariSemester($semester)
            ?? (int) AcademicYear::query()->where('is_active', true)->value('id');

        return ['tahun' => $tahun, 'semester' => $semester];
    }
}
