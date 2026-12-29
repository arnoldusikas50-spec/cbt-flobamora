<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionBank extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'subject_id',
        'teacher_id',
        'academic_year_id',
        'academic_semester_id',
        'exam_type_id',
        'kartu_soal_id',
        'level',
        'subtes_code',
        'kategori_bank',
        'soal_agama',
        'classrooms_scope',
        'total_questions',
        'total_displayed',
        'weight_pg',
        'kkm',
        'options_count',
        'quota_config',
        'is_active',
        'status_soal',
        'sync_uuid',
    ];

    protected $casts = [
        'classrooms_scope' => 'array',
        'quota_config' => 'array',
        'is_active' => 'boolean',
        'status_soal' => 'integer',
        'total_questions' => 'integer',
        'total_displayed' => 'integer',
        'weight_pg' => 'integer',
        'kkm' => 'integer',
        'options_count' => 'integer',
    ];

    /**
     * Daftar opsi Sub-tes / Kategori terkelompok (sumber kebenaran tunggal).
     *
     * @return array<string, array<string, string>>
     */
    public static function subtesOptionGroups(): array
    {
        return [
            'Ujian Reguler' => [
                'GENERAL' => 'Umum / Mata Pelajaran Reguler',
            ],
            'Literasi & Penalaran (ANBK / TKA / Tryout)' => [
                'LITERASI' => 'Literasi Membaca',
                'NUMERASI' => 'Literasi Numerasi & Data',
                'VERBAL' => 'Penalaran Verbal (Analogi, Analitis, Sinonim)',
                'KUANTITATIF' => 'Penalaran Kuantitatif (Deret & Aljabar)',
                'LOGIS' => 'Penalaran Logis & Spasial (Silogisme, Pola)',
            ],
            'Survei Asesmen Nasional (Non-Kognitif)' => [
                'SURVEI_KARAKTER' => 'Survei Karakter (Profil Lulusan 2026)',
                'SULINGJAR' => 'Survei Lingkungan Belajar (Sulingjar)',
            ],
            'Kelompok Mata Pelajaran' => [
                'BIN' => 'Bahasa Indonesia',
                'BING' => 'Bahasa Inggris',
                'MTK' => 'Matematika',
                'FIS' => 'Fisika',
                'KIM' => 'Kimia',
                'BIO' => 'Biologi',
                'GEO' => 'Geografi',
                'EKO' => 'Ekonomi',
                'SEJ' => 'Sejarah',
                'SOS' => 'Sosiologi',
                'PPN' => 'Pendidikan Pancasila',
                'INF' => 'Informatika',
                'KEAHLIAN' => 'Mapel Keahlian SMK',
            ],
        ];
    }

    /**
     * Versi datar [kode => label] dari opsi Sub-tes / Kategori.
     *
     * @return array<string, string>
     */
    public static function subtesOptions(): array
    {
        $flat = [];
        foreach (self::subtesOptionGroups() as $items) {
            $flat += $items;
        }

        return $flat;
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('number');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function kartuSoal(): BelongsTo
    {
        return $this->belongsTo(Kartusoal::class, 'kartu_soal_id');
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class, 'exam_type_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    /**
     * Nama bank benar-benar berbeda dari kodenya?
     *
     * Bank hasil impor Dapodik/Excel sering dinamai sama persis dengan kodenya
     * (mis. `SAS-EKO-X-2026`), jadi menampilkan keduanya membuat label dobel di
     * pemilih bank maupun judul halaman. Perbandingan mengabaikan spasi tepi dan
     * besar-kecil huruf supaya `sas-eko-x-2026` dan `SAS-EKO-X-2026` tetap satu.
     */
    public function namaBedaDariKode(): bool
    {
        $kode = mb_strtolower(trim((string) $this->code));
        $nama = mb_strtolower(trim((string) $this->name));

        return $nama !== '' && $nama !== $kode;
    }

    /**
     * Label satu baris bank soal: kode selalu tampil, nama menyusul hanya bila
     * benar-benar berbeda dari kode.
     */
    public function labelTampil(string $pemisah = ' — '): string
    {
        $kode = trim((string) $this->code);
        $nama = trim((string) $this->name);

        if ($kode === '') {
            return $nama;
        }

        return $this->namaBedaDariKode() ? $kode.$pemisah.$nama : $kode;
    }

    /**
     * Bank yang boleh dilihat dan disentuh seorang user.
     *
     * CI4 memaksa `id_guru` milik user yang login pada daftar bank (Cbtbanksoal::index),
     * jadi guru tidak pernah melihat bank guru lain. Port ini awalnya meninggalkan
     * pemaksaan itu di sisi baca, sehingga daftar dan isi bank terbuka untuk semua guru.
     * Guru tanpa baris master_guru (teacher) tidak punya bank sama sekali.
     */
    public function scopeDapatDilihat(Builder $query, ?User $user): Builder
    {
        if ($user && $user->hasRole(['admin', 'panitia'])) {
            return $query;
        }

        return $query->where('teacher_id', $user?->teacher?->id ?? 0);
    }

    public function isSurvey(): bool
    {
        return \App\Support\SurveiDimensi::isSurveyKategori($this->kategori_bank);
    }

    public function scopeReguler(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('kategori_bank')->orWhere('kategori_bank', \App\Support\SurveiDimensi::KATEGORI_REGULER);
        });
    }

    public function scopeSurvei(Builder $query): Builder
    {
        return $query->whereIn('kategori_bank', [
            \App\Support\SurveiDimensi::KATEGORI_KARAKTER,
            \App\Support\SurveiDimensi::KATEGORI_SULINGJAR,
        ]);
    }

    /**
     * Get planned quota for a specific type or all types.
     */
    public function getPlannedQuotas(): array
    {
        $default = [
            'jml_pg' => $this->total_questions ?? 0,
            'tampil_pg' => $this->total_displayed ?? 0,
            'bobot_pg' => $this->weight_pg ?? 100,
            'opsi' => $this->options_count ?? 5,
            'jml_kompleks' => 0,
            'tampil_kompleks' => 0,
            'bobot_kompleks' => 0,
            'jml_jodohkan' => 0,
            'tampil_jodohkan' => 0,
            'bobot_jodohkan' => 0,
            'jml_isian' => 0,
            'tampil_isian' => 0,
            'bobot_isian' => 0,
            'jml_esai' => 0,
            'tampil_esai' => 0,
            'bobot_esai' => 0,
            'jml_likert' => 0,
            'tampil_likert' => 0,
            'jml_frekuensi' => 0,
            'tampil_frekuensi' => 0,
            'jml_kondisi' => 0,
            'tampil_kondisi' => 0,
            'jml_ya_tidak' => 0,
            'tampil_ya_tidak' => 0,
        ];

        return array_merge($default, $this->quota_config ?? []);
    }

    /**
     * Ambil kuota terencana untuk satu jenis soal tanpa harus menghafal key jml_*.
     */
    public function quotaForType(\App\Enums\QuestionType|string $type): int
    {
        $val = $type instanceof \App\Enums\QuestionType ? $type->value : strtolower(trim($type));
        $quotas = $this->getPlannedQuotas();

        return (int) match ($val) {
            'pg', '1' => $quotas['jml_pg'] ?? 0,
            'pgk', 'pgkk', '2' => $quotas['jml_kompleks'] ?? 0,
            'jodohkan', '3' => $quotas['jml_jodohkan'] ?? 0,
            'isian', '4' => $quotas['jml_isian'] ?? 0,
            'esai', '5' => $quotas['jml_esai'] ?? 0,
            'likert', '6' => $quotas['jml_likert'] ?? 0,
            'frekuensi', '7' => $quotas['jml_frekuensi'] ?? 0,
            'kondisi', '8' => $quotas['jml_kondisi'] ?? 0,
            'ya_tidak', '9' => $quotas['jml_ya_tidak'] ?? 0,
            default => 0,
        };
    }

    /**
     * Total target questions planned across all types.
     */
    public function getTotalTargetCount(): int
    {
        $q = $this->getPlannedQuotas();

        if ($this->isSurvey()) {
            return (int) ($q['jml_likert'] ?? 0)
                + (int) ($q['jml_frekuensi'] ?? 0)
                + (int) ($q['jml_kondisi'] ?? 0)
                + (int) ($q['jml_ya_tidak'] ?? 0);
        }

        return (int) ($q['jml_pg'] ?? 0)
            + (int) ($q['jml_kompleks'] ?? 0)
            + (int) ($q['jml_jodohkan'] ?? 0)
            + (int) ($q['jml_isian'] ?? 0)
            + (int) ($q['jml_esai'] ?? 0);
    }

    /**
     * Total displayed questions planned across all types.
     */
    public function getTotalTargetDisplayed(): int
    {
        $q = $this->getPlannedQuotas();

        if ($this->isSurvey()) {
            return (int) ($q['tampil_likert'] ?? 0)
                + (int) ($q['tampil_frekuensi'] ?? 0)
                + (int) ($q['tampil_kondisi'] ?? 0)
                + (int) ($q['tampil_ya_tidak'] ?? 0);
        }

        return (int) ($q['tampil_pg'] ?? 0)
            + (int) ($q['tampil_kompleks'] ?? 0)
            + (int) ($q['tampil_jodohkan'] ?? 0)
            + (int) ($q['tampil_isian'] ?? 0)
            + (int) ($q['tampil_esai'] ?? 0);
    }

    /**
     * Kelompok jenis butir untuk bank survei (Likert, Frekuensi, Kondisi, Ya/Tidak).
     *
     * @return array<string, array{jenis:int, bucket:string, label:string, tipe:list<string>, nama:string}>
     */
    public static function kelompokTampilSurvei(): array
    {
        return [
            'likert' => ['jenis' => 6, 'bucket' => 'likert', 'label' => 'likert', 'tipe' => ['likert'], 'nama' => 'Skala Likert'],
            'frekuensi' => ['jenis' => 7, 'bucket' => 'frekuensi', 'label' => 'frekuensi', 'tipe' => ['frekuensi'], 'nama' => 'Skala Frekuensi'],
            'kondisi' => ['jenis' => 8, 'bucket' => 'kondisi', 'label' => 'kondisi', 'tipe' => ['kondisi'], 'nama' => 'Pilihan Kondisi'],
            'ya_tidak' => ['jenis' => 9, 'bucket' => 'ya_tidak', 'label' => 'ya_tidak', 'tipe' => ['ya_tidak'], 'nama' => 'Ya / Tidak'],
        ];
    }

    /**
     * Kelompok jenis soal untuk flag `tampilkan` per butir (port `cbt_soal.tampilkan`).
     * Kunci = bucket kuota dari Kartusoal::quotaKey(); 'jenis' = nomor tab warisan
     * CI4 yang dipakai layar butir, 'label' = sufiks kunci tampil_{label} pada kuota,
     * 'tipe' = nilai enum question_type yang termasuk kelompok ini.
     *
     * PG Kompleks dan Benar/Salah berbagi satu kuota (jenis 2) — sama seperti
     * quotaViolation() dan Kartusoal::quotaConfigFromCounts().
     *
     * @return array<string, array{jenis:int, bucket:string, label:string, tipe:list<string>, nama:string}>
     */
    public static function kelompokTampil(): array
    {
        return [
            'pg' => ['jenis' => 1, 'bucket' => 'pg', 'label' => 'pg', 'tipe' => ['pg'], 'nama' => 'Pilihan Ganda'],
            'pgk' => ['jenis' => 2, 'bucket' => 'pgk', 'label' => 'kompleks', 'tipe' => ['pgk', 'pgkk'], 'nama' => 'PG Kompleks & Benar/Salah'],
            'jodohkan' => ['jenis' => 3, 'bucket' => 'jodohkan', 'label' => 'jodohkan', 'tipe' => ['jodohkan'], 'nama' => 'Menjodohkan'],
            'isian' => ['jenis' => 4, 'bucket' => 'isian', 'label' => 'isian', 'tipe' => ['isian'], 'nama' => 'Isian Singkat'],
            'esai' => ['jenis' => 5, 'bucket' => 'esai', 'label' => 'esai', 'tipe' => ['esai'], 'nama' => 'Esai / Uraian'],
        ];
    }

    /**
     * Kelompok berdasarkan nomor tab/`jenis` warisan CI4.
     *
     * @return ?array{jenis:int, bucket:string, label:string, tipe:list<string>, nama:string}
     */
    public static function kelompokTampilDariJenis(int $jenis): ?array
    {
        foreach (self::kelompokTampil() + self::kelompokTampilSurvei() as $kelompok) {
            if ($kelompok['jenis'] === $jenis) {
                return $kelompok;
            }
        }

        return null;
    }

    /**
     * `question_type` bisa datang sebagai enum (cast model) atau string mentah dari
     * query; Kartusoal::quotaKey() hanya menerima string.
     */
    public static function tipeNilai(mixed $tipe): string
    {
        return $tipe instanceof QuestionType ? $tipe->value : (string) $tipe;
    }

    /**
     * Target butir yang harus dikirim ke ujian untuk satu kelompok jenis
     * (kolom tampil_{label} pada kuota bank). 0 berarti kuota belum dikonfigurasi.
     */
    public function targetTampil(int $jenis): int
    {
        $kelompok = self::kelompokTampilDariJenis($jenis);

        if (! $kelompok) {
            return 0;
        }

        return (int) ($this->getPlannedQuotas()['tampil_'.$kelompok['label']] ?? 0);
    }

    /**
     * Jumlah butir yang benar-benar ditandai tampil, per bucket jenis.
     *
     * @return array<string, int>
     */
    public function hitungTampil(): array
    {
        $kelompok = $this->isSurvey() ? self::kelompokTampilSurvei() : self::kelompokTampil();
        $hasil = array_fill_keys(array_keys($kelompok), 0);

        $terkumpul = Question::query()
            ->where('question_bank_id', $this->id)
            ->where('tampilkan', true)
            ->pluck('question_type')
            ->map(fn ($tipe) => self::tipeNilai($tipe));

        foreach ($terkumpul as $tipe) {
            $bucket = $this->isSurvey() ? $tipe : Kartusoal::quotaKey($tipe);

            if (isset($hasil[$bucket])) {
                $hasil[$bucket]++;
            }
        }

        return $hasil;
    }

    /**
     * Total butir bank ini yang dikirim ke ujian.
     */
    public function totalTampil(): int
    {
        return array_sum($this->hitungTampil());
    }

    /**
     * Hitung ulang penghitung butir dan status selesai dari isi aktual.
     *
     * Satu-satunya definisi "selesai" adalah periksaKelengkapanTampil(): bank
     * dianggap selesai bila setiap kelompok yang punya target tampil_* sudah
     * memenuhinya. Semua jalur mutasi butir harus memanggil ini, bukan menulis
     * total_questions/status_soal sendiri, supaya counter tidak pernah menyimpang
     * dari tabel questions.
     */
    public function segarkanStatus(): self
    {
        $this->total_questions = $this->questions()->count();
        // total_displayed SENGAJA tidak disentuh: kolom ini dipakai getPlannedQuotas()
        // sebagai fallback target tampil_pg, jadi menimpanya dari isi aktual akan
        // mengubah rencana kuota bank yang belum punya quota_config.
        $this->status_soal = $this->periksaKelengkapanTampil()['selesai'] ? 1 : 0;
        $this->save();

        return $this;
    }

    /**
     * Bank dianggap selesai bila setiap jenis yang punya target tampil sudah
     * memenuhi targetnya (port CI4 Cbtbanksoal::syncBankStatus). Jenis tanpa
     * target diabaikan; bank kosong tidak pernah dianggap selesai.
     *
     * @return array{selesai:bool, rincian:list<array{jenis:int, nama:string, target:int, tampil:int, tersimpan:int}>}
     */
    public function periksaKelengkapanTampil(): array
    {
        $isSurvey = $this->isSurvey();
        $tersimpanByBucket = Question::query()
            ->where('question_bank_id', $this->id)
            ->pluck('question_type')
            ->countBy(fn ($tipe) => $isSurvey ? self::tipeNilai($tipe) : Kartusoal::quotaKey(self::tipeNilai($tipe)))
            ->all();

        $tampil = $this->hitungTampil();
        $rincian = [];
        $selesai = $tersimpanByBucket !== [];

        $kelompokDaftar = $isSurvey ? self::kelompokTampilSurvei() : self::kelompokTampil();
        foreach ($kelompokDaftar as $bucket => $kelompok) {
            $target = (int) ($this->getPlannedQuotas()['tampil_'.$kelompok['label']] ?? 0);

            if ($target <= 0) {
                continue;
            }

            $aktual = $tampil[$bucket] ?? 0;
            $rincian[] = [
                'jenis' => $kelompok['jenis'],
                'nama' => $kelompok['nama'],
                'target' => $target,
                'tampil' => $aktual,
                'tersimpan' => $tersimpanByBucket[$bucket] ?? 0,
            ];

            if ($aktual < $target) {
                $selesai = false;
            }
        }

        return ['selesai' => $selesai, 'rincian' => $rincian];
    }
}
