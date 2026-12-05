<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CapaianPembelajaran extends Model
{
    use HasFactory;

    protected $table = 'capaian_pembelajaran';

    protected $fillable = [
        'kode',
        'deskripsi',
        'tingkat',
        'mapel_id',
        'teacher_id',
        'academic_year_id',
        'academic_semester_id',
        'kode_cp',
        'elemen_cp',
        'fase',
        'tp_sikap',
        'tp_keterampilan',
        'level_kognitif',
        'materi_pokok',
        'kriteria_ketercapaian',
        'is_active',
        'urutan',
        'jp',
        'status',
    ];

    protected $casts = [
        'teacher_id' => 'integer',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'mapel_id' => 'integer',
        'is_active' => 'boolean',
        'urutan' => 'integer',
        'jp' => 'integer',
    ];

    /** Level kognitif Taksonomi Bloom yang diterima (CI4: C1–C6). */
    public const LEVEL_KOGNITIF = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];

    /**
     * Baris tanpa guru = master CP kelolaan admin; baris ber-guru = TP milik satu guru
     * pada satu semester (paritas CI4 `e_tujuan_pembelajaran` vs `e_capaian_pembelajaran`).
     */
    public function scopeMaster(Builder $query): Builder
    {
        return $query->whereNull('teacher_id');
    }

    public function scopeMilik(Builder $query, int $teacherId): Builder
    {
        return $query->where('teacher_id', $teacherId);
    }

    /**
     * Yang boleh dipakai guru ini: TP buatannya sendiri ditambah master sekolah.
     * Tanpa batasan ini, satu guru melihat (dan bisa menilai) TP guru lain.
     */
    public function scopeDipakaiOleh(Builder $query, ?int $teacherId): Builder
    {
        return $query->where(function (Builder $q) use ($teacherId) {
            $q->whereNull('teacher_id');
            if ($teacherId !== null) {
                $q->orWhere('teacher_id', $teacherId);
            }
        });
    }

    /**
     * TP yang boleh dipasang pada sebuah kartu soal / bank soal.
     *
     * Kolom periode di tabel ini bernilai 0 pada baris lama dan pada master CP kelolaan
     * admin, jadi periode hanya dibandingkan bila barisnya benar-benar membawa periode.
     * Tanpa pengecualian itu, seluruh data pra-paritas menjadi tak terpakai.
     */
    public function scopeCocokUntuk(Builder $query, ?int $mapelId, ?int $tahunId = null, ?int $semesterId = null): Builder
    {
        $query->where('is_active', true);

        if ($mapelId === null || $mapelId <= 0) {
            // Mapel acuan belum diketahui: tidak ada yang bisa dinyatakan cocok.
            return $query->whereRaw('1 = 0');
        }

        $query->where('mapel_id', $mapelId);

        foreach (['academic_year_id' => $tahunId, 'academic_semester_id' => $semesterId] as $kolom => $nilai) {
            if ($nilai === null || $nilai <= 0) {
                continue;
            }

            $query->where(function (Builder $q) use ($kolom, $nilai) {
                $q->whereNull($kolom)->orWhere($kolom, 0)->orWhere($kolom, $nilai);
            });
        }

        return $query;
    }

    /**
     * TP yang masih berlaku untuk sebuah periode. Baris ber-periode 0/null adalah
     * data lama/master dan berlaku di semua periode; selain itu tahun dan semester
     * harus sama. Periode bernilai 0 (belum ada yang aktif) hanya cocok dengan
     * baris tanpa periode — TP bersyarat tahun tidak boleh tercampur antar-semester.
     */
    public function scopeBerlakuPada(Builder $query, int $tahunId, int $semesterId): Builder
    {
        foreach ([['academic_year_id', $tahunId], ['academic_semester_id', $semesterId]] as [$kolom, $nilai]) {
            if ($nilai > 0) {
                $query->where(fn (Builder $q) => $q->whereNull($kolom)->orWhere($kolom, 0)->orWhere($kolom, $nilai));
            } else {
                $query->where(fn (Builder $q) => $q->whereNull($kolom)->orWhere($kolom, 0));
            }
        }

        return $query;
    }

    /**
     * Apakah TP ini relevan untuk sebuah tingkat kelas. `tingkat` numerik adalah
     * tingkat kelas ("10", "11"); nilai non-numerik seperti "C3" adalah level
     * kognitif lama dan tidak membatasi kelas. TP tanpa tingkat/fase berlaku umum;
     * TP ber-fase tanpa tingkat dibatasi fase kelasnya.
     */
    public static function cocokUntukKelas(mixed $tingkat, mixed $fase, string $levelKelas): bool
    {
        $t = trim((string) $tingkat);
        $level = trim($levelKelas);

        if ($t !== '' && ctype_digit($t)) {
            // Level kelas tidak numerik tidak bisa dibandingkan — jangan sembunyikan TP.
            return $level === '' || ! ctype_digit($level) || (int) $t === (int) $level;
        }

        $f = strtoupper(trim((string) $fase));

        if ($f !== '') {
            $faseKelas = self::faseDariTingkat($level);

            return $faseKelas === null || $f === $faseKelas;
        }

        return true;
    }

    /**
     * Versi satu baris dari scopeCocokUntuk() — untuk pemeriksaan nilai yang baru dikirim.
     */
    public function bolehUntuk(?int $mapelId, ?int $tahunId = null, ?int $semesterId = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($mapelId === null || $mapelId <= 0 || (int) $this->mapel_id !== $mapelId) {
            return false;
        }

        foreach (['academic_year_id' => $tahunId, 'academic_semester_id' => $semesterId] as $kolom => $nilai) {
            if ($nilai === null || $nilai <= 0) {
                continue;
            }

            $punya = (int) $this->{$kolom};

            if ($punya !== 0 && $punya !== $nilai) {
                return false;
            }
        }

        return true;
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'mapel_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'mapel_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class, 'academic_semester_id');
    }

    public function kartuSoalItems(): HasMany
    {
        return $this->hasMany(KartusoalItem::class, 'tujuan_pembelajaran_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'tujuan_pembelajaran_id');
    }

    public function nilaiGuru(): HasMany
    {
        return $this->hasMany(NilaiGuru::class, 'tujuan_pembelajaran_id');
    }

    public function isUsed(): bool
    {
        // Ledger tanpa FK: TP yang hilang meninggalkan penunjuk yatim dan membuka duplikat indeks unik.
        return $this->kartuSoalItems()->exists() || $this->questions()->exists() || $this->nilaiGuru()->exists();
    }

    /**
     * Fase otomatis dari tingkat kelas, sama seperti CI4 `faseFromTingkat()`.
     */
    public static function faseDariTingkat(mixed $tingkat): ?string
    {
        $t = (int) $tingkat;

        return match (true) {
            $t >= 1 && $t <= 2 => 'A',
            $t >= 3 && $t <= 4 => 'B',
            $t >= 5 && $t <= 6 => 'C',
            $t >= 7 && $t <= 9 => 'D',
            $t === 10 => 'E',
            $t >= 11 && $t <= 13 => 'F',
            default => null,
        };
    }

    public static function labelFase(?string $fase): string
    {
        $labels = [
            'A' => 'Fase A (Kelas 1-2 SD)',
            'B' => 'Fase B (Kelas 3-4 SD)',
            'C' => 'Fase C (Kelas 5-6 SD)',
            'D' => 'Fase D (Kelas 7-9 SMP)',
            'E' => 'Fase E (Kelas 10 SMA/SMK)',
            'F' => 'Fase F (Kelas 11-12 SMA/SMK)',
        ];

        return $labels[$fase] ?? ($fase ? "Fase {$fase}" : 'Umum');
    }

    /**
     * Kosong -> null; nilai tak dikenal -> C4 (CI4 menolak level abal-abal hasil impor/AI).
     */
    public static function normalisasiLevelKognitif(mixed $raw): ?string
    {
        $val = strtoupper(trim((string) ($raw ?? '')));

        if ($val === '') {
            return null;
        }

        return in_array($val, self::LEVEL_KOGNITIF, true) ? $val : 'C4';
    }

    /**
     * Tebak level Bloom dari KKO di awal rumusan — CI4 memakainya saat guru tidak
     * mengisi level secara eksplisit.
     */
    public static function deteksiLevelKognitif(string $tujuan): string
    {
        $lower = mb_strtolower(trim($tujuan));

        $map = [
            'C1' => ['menyebutkan', 'mengidentifikasi', 'mendaftar', 'mengenali', 'memilih'],
            'C2' => ['menjelaskan', 'membandingkan', 'mengklasifikasikan', 'merangkum', 'menguraikan', 'mendeskripsikan', 'menafsirkan'],
            'C3' => ['menghitung', 'menerapkan', 'menggunakan', 'melaksanakan', 'melakukan', 'memecahkan', 'mengoperasikan'],
            'C4' => ['menganalisis', 'membedakan', 'mengorganisasikan', 'menghubungkan', 'mengkategorikan'],
            'C5' => ['menilai', 'mengkritisi', 'menyimpulkan', 'membuktikan', 'mempertahankan', 'mengevaluasi', 'mengkritik'],
            'C6' => ['merancang', 'menghasilkan', 'merumuskan', 'menciptakan', 'membangun', 'mengembangkan', 'menyusun', 'membuat'],
        ];

        foreach ($map as $level => $kkos) {
            foreach ($kkos as $kko) {
                if (str_starts_with($lower, $kko) || str_contains($lower, ' '.$kko.' ') || str_contains($lower, ' '.$kko)) {
                    return $level;
                }
            }
        }

        return 'C4';
    }

    /**
     * Kode CP hanya boleh huruf/angka/dash/titik — CI4 membuang kode yang mengandung spasi
     * atau markup agar tidak jadi rujukan yatim.
     */
    public static function sanitasiKodeCp(mixed $raw): ?string
    {
        $val = trim((string) ($raw ?? ''));

        if ($val === '' || ! preg_match('/^[A-Za-z0-9\-_.]+$/', $val)) {
            return null;
        }

        return $val;
    }

    public static function sanitasiTeks(mixed $raw): ?string
    {
        $val = trim((string) ($raw ?? ''));

        return $val === '' ? null : $val;
    }
}
