<?php

namespace App\Models;

use App\Models\Concerns\BerjejakAudit;
use App\Models\Kurikulum\CpElemen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Capaian Pembelajaran (CP) — induk dari Tujuan Pembelajaran.
 *
 * Sejak fase 4 (contract) bacaan model ini lewat VIEW union
 * `v_cakupan_pembelajaran` yang memuat master CP (`teacher_id NULL`, tabel
 * `capaian_pembelajaran`) dan TP (`teacher_id` terisi, tabel
 * `tujuan_pembelajaran`). **Tanpa global scope**, lihat
 * docs/ANALISIS_REKOMENDASI_MODUL_TP.md §4 F2: 541 rujukan kartu soal dan butir soal
 * menunjuk baris master, jadi penyaringan dilakukan eksplisit lewat scope
 * `master()`, `dipakaiOleh()`, `cocokUntuk()`, dan `berlakuPada()`.
 *
 * @internal Jalur baca/tulis TP memakai `TujuanPembelajaran`; model ini untuk master
 *           CP dan helper pencocokan yang menurut desain mencakup master + TP.
 *           Jangan menambahkan global scope `whereNotNull('teacher_id')` — itu
 *           memutus rujukan master di kartu soal, butir soal, dan nilai.
 */
class CapaianPembelajaran extends Model
{
    use BerjejakAudit;
    use HasFactory;

    /**
     * Sejak fase 4 (contract) model ini membaca VIEW union
     * `v_cakupan_pembelajaran` — baris master CP + baris TP — sehingga semua
     * query lama (termasuk 542 rujukan yang menunjuk master, keputusan R1)
     * tetap resolve tanpa mengubah call site. Scope `master()`/`tp()` tetap
     * berarti dan tetap eksplisit.
     *
     * Tulisan dialihkan ke tabel fisik yang sesuai peran baris oleh
     * performInsert/performUpdate/performDeleteOnModel di bawah: baris
     * `teacher_id NULL` → `capaian_pembelajaran`, sisanya →
     * `tujuan_pembelajaran`. View UNION tidak bisa di-INSERT/UPDATE/DELETE.
     */
    protected $table = 'v_cakupan_pembelajaran';

    /**
     * Kolom yang boleh ditulis. Dipakai bersama `TujuanPembelajaran` agar dua model
     * pada satu tabel tidak menyimpang saat salah satu kolom ditambah.
     */
    public const KOLOM_TP = [
        'kode',
        'deskripsi',
        'tingkat',
        'mapel_id',
        'teacher_id',
        'cp_id',
        'elemen_id',
        'academic_year_id',
        'academic_semester_id',
        'atp_semester_id',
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
        'disetujui_oleh',
        'disetujui_at',
        'sumber_regulasi',
    ];

    /** Cast bersama; lihat KOLOM_TP. */
    public const CASTS = [
        'teacher_id' => 'integer',
        'cp_id' => 'integer',
        'elemen_id' => 'integer',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'atp_semester_id' => 'integer',
        'mapel_id' => 'integer',
        'is_active' => 'boolean',
        'urutan' => 'integer',
        'jp' => 'integer',
        'disetujui_oleh' => 'integer',
        'disetujui_at' => 'datetime',
    ];

    protected $fillable = self::KOLOM_TP;

    protected $casts = self::CASTS;

    /** Level kognitif Taksonomi Bloom yang diterima (CI4: C1–C6). */
    public const LEVEL_KOGNITIF = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];

    /**
     * Jejak audit dipasang lewat trait BerjejakAudit, dipakai bersama oleh model ini
     * (master CP) dan TujuanPembelajaran (TP guru). Trait, bukan inheritance, supaya
     * hook tidak terdaftar dua kali untuk satu penyimpanan.
     */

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
     * Alias fase untuk pencocokan. Kolom `fase` adalah sumber utama, tetapi data lama
     * menyimpan fase di `tingkat` (huruf fase atau angka kelas), sehingga keduanya
     * perlu dikenali saat menyaring CP.
     *
     * @return array<int, string>
     */
    public static function aliasFase(mixed $raw): array
    {
        $v = strtoupper(trim((string) $raw));

        if ($v === '') {
            return [];
        }

        $petaKelas = [
            '1' => 'A', '2' => 'A', '3' => 'B', '4' => 'B', '5' => 'C', '6' => 'C',
            '7' => 'D', '8' => 'D', '9' => 'D', '10' => 'E', '11' => 'F', '12' => 'F', '13' => 'F',
        ];

        $fase = $petaKelas[$v] ?? (strlen($v) === 1 && ctype_alpha($v) ? $v : null);

        if ($fase === null || ! in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            return [$v];
        }

        $alias = [$fase];
        foreach ($petaKelas as $kelas => $f) {
            if ($f === $fase) {
                // String, bukan int: view union `v_cakupan_pembelajaran` tidak
                // membawa afinitas kolom, jadi binding numerik tidak akan cocok
                // dengan nilai TEXT '10' dari tabel master.
                $alias[] = (string) $kelas;
            }
        }

        return array_values(array_unique($alias));
    }

    /**
     * Saring CP berdasarkan fase, menerima huruf fase maupun angka kelas.
     * Baris yang sudah punya kolom `fase` tidak lagi dicocokkan lewat `tingkat`
     * supaya nilai lama yang bertentangan tidak menang.
     */
    public function scopeUntukFase(Builder $query, mixed $raw): Builder
    {
        $alias = self::aliasFase($raw);

        if ($alias === []) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($alias) {
            $q->where(function (Builder $sub) use ($alias) {
                $sub->whereNotNull('fase')->whereIn('fase', $alias);
            })->orWhere(function (Builder $sub) use ($alias) {
                $sub->whereNull('fase')->whereIn('tingkat', $alias);
            });
        });
    }

    /**
     * Saring CP master berdasarkan kelas (tingkat). Baris tanpa kelas dan baris
     * lama yang menyimpan huruf fase di `tingkat` tetap ikut; baris kelas lain
     * tidak ikut agar TP yang dihasilkan sesuai kelas yang dipilih.
     */
    public function scopeUntukKelas(Builder $query, mixed $tingkat): Builder
    {
        $t = trim((string) $tingkat);

        if ($t === '' || ! ctype_digit($t)) {
            return $query;
        }

        $fase = self::faseDariTingkat($t);

        return $query->where(function (Builder $q) use ($t, $fase) {
            $q->whereNull('tingkat')
                ->orWhere('tingkat', '')
                ->orWhere('tingkat', $t);

            if ($fase !== null) {
                $q->orWhere('tingkat', $fase);
            }
        });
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
        // Status kosong/NULL berasal dari baris master CP lama (impor CI4) dan sudah
        // dibaca sebagai approved oleh bolehUntuk(). Penyaring ini harus memakai
        // aturan yang sama, kalau tidak kartu lama diblokir sebagai "tanpa TP".
        $query->where('is_active', true)->where(function (Builder $q) {
            $q->whereNull('status')->orWhereIn('status', ['', 'approved']);
        });

        if ($mapelId === null || $mapelId <= 0) {
            // Mapel acuan belum diketahui: tidak ada yang bisa dinyatakan cocok.
            return $query->whereRaw('1 = 0');
        }

        $query->where('mapel_id', $mapelId);

        foreach (['academic_year_id' => $tahunId, 'academic_semester_id' => $semesterId] as $kolom => $nilai) {
            if ($nilai === null || $nilai <= 0) {
                continue;
            }

            if ($kolom === 'academic_semester_id') {
                // Semester efektif TP = alokasi ATP bila ada, fallback semester asal.
                $query->where(function (Builder $q) use ($nilai) {
                    $q->whereRaw('COALESCE(atp_semester_id, academic_semester_id) IS NULL')
                        ->orWhereRaw('COALESCE(atp_semester_id, academic_semester_id) = 0')
                        ->orWhereRaw('COALESCE(atp_semester_id, academic_semester_id) = ?', [$nilai]);
                });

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
            // Semester efektif = alokasi ATP bila ada, fallback semester asal.
            $ekspresi = $kolom === 'academic_semester_id'
                ? 'COALESCE(atp_semester_id, academic_semester_id)'
                : $kolom;

            if ($nilai > 0) {
                $query->where(fn (Builder $q) => $q->whereRaw("{$ekspresi} IS NULL")->orWhereRaw("{$ekspresi} = 0")->orWhereRaw("{$ekspresi} = ?", [$nilai]));
            } else {
                $query->where(fn (Builder $q) => $q->whereRaw("{$ekspresi} IS NULL")->orWhereRaw("{$ekspresi} = 0"));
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
     * Status yang dianggap sudah disetujui. Baris master CP lama tidak menyimpan
     * status (NULL) atau menyimpannya kosong; keduanya harus dibaca approved agar
     * scopeCocokUntuk() dan bolehUntuk() tidak berbeda pendapat.
     */
    public static function statusDisetujui(mixed $status): bool
    {
        $s = trim((string) $status);

        return $s === '' || $s === 'approved';
    }

    /**
     * Versi satu baris dari scopeCocokUntuk() — untuk pemeriksaan nilai yang baru dikirim.
     */
    public function bolehUntuk(?int $mapelId, ?int $tahunId = null, ?int $semesterId = null): bool
    {
        if (! $this->is_active || ! self::statusDisetujui($this->status)) {
            return false;
        }

        if ($mapelId === null || $mapelId <= 0 || (int) $this->mapel_id !== $mapelId) {
            return false;
        }

        // Semester efektif = alokasi ATP bila ada, fallback semester asal.
        $nilaiKolom = [
            'academic_year_id' => (int) $this->academic_year_id,
            'academic_semester_id' => (int) ($this->atp_semester_id ?: $this->academic_semester_id),
        ];

        foreach (['academic_year_id' => $tahunId, 'academic_semester_id' => $semesterId] as $kolom => $nilai) {
            if ($nilai === null || $nilai <= 0) {
                continue;
            }

            $punya = $nilaiKolom[$kolom];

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

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class, 'academic_semester_id');
    }

    /** Semester alokasi hasil ATP (Ganjil/Genap); null = belum dialokasikan. */
    public function atpSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class, 'atp_semester_id');
    }

    public function kartuSoalItems(): HasMany
    {
        return $this->hasMany(KartusoalItem::class, 'tujuan_pembelajaran_id');
    }

    /** CP induk (master) dari sebuah TP. */
    public function indukCp(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cp_id');
    }

    /** TP yang diturunkan dari CP master ini. */
    public function turunanTp(): HasMany
    {
        return $this->hasMany(self::class, 'cp_id');
    }

    /** Elemen CP milik master ini. */
    public function elemen(): HasMany
    {
        return $this->hasMany(CpElemen::class, 'capaian_pembelajaran_id');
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
        return $this->kartuSoalItems()->exists()
            || $this->questions()->exists()
            || $this->nilaiGuru()->exists()
            || $this->turunanTp()->exists();
    }

    /**
     * Apakah tingkat kelas ini sesuai jenjang sekolah (pengaturan `/cbt/admin/setting`).
     * SMA/SMK/MA -> 10-12, SMP/MTs -> 7-9, SD/MI -> 1-6, lainnya -> 1-13.
     */
    public static function tingkatDiizinkan(int $tingkat): bool
    {
        $jenjang = strtoupper(trim((string) AppSetting::instance()->jenjang));

        $diizinkan = match (true) {
            in_array($jenjang, ['SMA', 'SMK', 'MA'], true) => [10, 11, 12],
            in_array($jenjang, ['SMP', 'MTS', 'SMP / MTS'], true) => [7, 8, 9],
            in_array($jenjang, ['SD', 'MI'], true) => range(1, 6),
            default => range(1, 13),
        };

        return in_array($tingkat, $diizinkan, true);
    }

    /**
     * Daftar fase aktif sesuai pengaturan jenjang di `/cbt/admin/setting`.
     *
     * @return array<int, string>
     */
    public static function faseAktif(): array
    {
        $fases = array_values(array_unique(array_filter(array_map(
            fn ($t) => self::faseDariTingkat($t),
            \App\Support\TingkatKelas::daftar()
        ))));

        return $fases !== [] ? $fases : ['D', 'E', 'F'];
    }

    /**
     * Peta seluruh fase => label ringkas untuk pilihan UI.
     *
     * @return array<string, string>
     */
    public static function opsiFaseSemua(): array
    {
        return [
            'A' => 'Fase A (Kelas 1-2 SD)',
            'B' => 'Fase B (Kelas 3-4 SD)',
            'C' => 'Fase C (Kelas 5-6 SD)',
            'D' => 'Fase D (Kelas 7-9 SMP/MTs)',
            'E' => 'Fase E (Kelas 10 SMA/SMK/MA)',
            'F' => 'Fase F (Kelas 11-12 SMA/SMK/MA)',
        ];
    }

    /**
     * Peta fase => label khusus untuk fase yang aktif sesuai jenjang sekolah.
     *
     * @return array<string, string>
     */
    public static function opsiFaseAktif(): array
    {
        $aktif = self::faseAktif();

        return array_intersect_key(self::opsiFaseSemua(), array_flip($aktif));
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

    /**
     * Peta tingkat kelas => fase untuk view/JS. Diturunkan dari faseDariTingkat()
     * agar PHP dan JS selalu memakai aturan yang sama.
     *
     * @return array<string, string>
     */
    public static function petaFaseKelas(): array
    {
        $peta = [];
        for ($t = 1; $t <= 13; $t++) {
            $fase = self::faseDariTingkat($t);
            if ($fase !== null) {
                $peta[(string) $t] = $fase;
            }
        }

        return $peta;
    }

    /**
     * Kode CP berikutnya untuk satu mapel (dan fase bila ada), mis. MAT-E-001.
     * Prefix memakai kode mapel agar kode tidak bentrok antar mapel.
     */
    public static function kodeCpBerikutnya(?int $mapelId = null, ?string $fase = null): string
    {
        $prefix = 'CP';
        if ($mapelId !== null && $mapelId > 0) {
            $subject = Subject::query()->find($mapelId);
            // Pakai singkatan dulu, lalu kode mapel; potong agar kode tetap pendek.
            $sumber = trim((string) ($subject?->short_name ?? '')) !== ''
                ? (string) $subject->short_name
                : (string) ($subject?->code ?? '');
            $kodeMapel = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $sumber));
            if ($kodeMapel === '') {
                $kodeMapel = 'M'.$mapelId;
            }
            $prefix .= '-'.substr($kodeMapel, 0, 6);
        }

        $f = strtoupper(trim((string) ($fase ?? '')));
        if (in_array($f, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            $prefix .= '-'.$f;
        }

        // Sisakan ruang untuk "-001" dalam batas kolom kode (20 karakter).
        $prefix = substr($prefix, 0, 15);

        $nomor = 0;
        $kodeAda = static::query()->master()
            ->where('kode', 'like', $prefix.'-%')
            ->pluck('kode');

        foreach ($kodeAda as $kode) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $kode, $m) === 1) {
                $nomor = max($nomor, (int) $m[1]);
            }
        }

        do {
            $nomor++;
            $kode = $prefix.'-'.str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
        } while (static::query()->master()->where('kode', $kode)->exists());

        return $kode;
    }

    /** Rentang kelas tiap fase (label ringkas). */
    public const KELAS_FASE = [
        'A' => '1-2', 'B' => '3-4', 'C' => '5-6', 'D' => '7-9', 'E' => '10', 'F' => '11-12',
    ];

    /**
     * Fase huruf yang berlaku untuk satu baris. Kolom `fase` adalah sumber utama;
     * baris lama yang menyimpan fase/angka kelas di `tingkat` tetap dikenali.
     */
    public static function faseEfektif(mixed $fase, mixed $tingkat = null): ?string
    {
        $f = strtoupper(trim((string) ($fase ?? '')));
        if (in_array($f, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            return $f;
        }

        foreach (self::aliasFase($tingkat) as $alias) {
            if (strlen($alias) === 1 && in_array($alias, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
                return $alias;
            }
        }

        return null;
    }

    /**
     * Label kelas untuk kolom Fase. Kelas dari `tingkat` hanya dipakai bila cocok
     * dengan fasenya; bila tidak cocok atau kosong, pakai rentang kelas fase itu.
     */
    public static function labelKelas(mixed $fase, mixed $tingkat = null): string
    {
        $f = self::faseEfektif($fase, $tingkat);
        $t = trim((string) ($tingkat ?? ''));

        if ($f === null) {
            return ctype_digit($t) ? 'Kelas '.$t : '';
        }

        if (ctype_digit($t) && self::faseDariTingkat((int) $t) === $f) {
            return 'Kelas '.$t;
        }

        return 'Kelas '.self::KELAS_FASE[$f];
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
     * Kosong -> null; nilai tak dikenal -> null (bukan ditebak C4) supaya data
     * level kognitif tidak tercemar hasil pemaksaan saat impor/batch/AI.
     */
    public static function normalisasiLevelKognitif(mixed $raw): ?string
    {
        $val = strtoupper(trim((string) ($raw ?? '')));

        if ($val === '') {
            return null;
        }

        return in_array($val, self::LEVEL_KOGNITIF, true) ? $val : null;
    }

    /**
     * Tebak level Bloom dari KKO di awal rumusan — CI4 memakainya saat guru tidak
     * mengisi level secara eksplisit.
     */
    public static function deteksiLevelKognitif(string $tujuan): ?string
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

        // KKO utama ada di awal rumusan: itu yang menentukan level, bukan kata
        // yang kebetulan muncul di lingkup materi.
        foreach ($map as $level => $kkos) {
            foreach ($kkos as $kko) {
                if ($lower === $kko || str_starts_with($lower, $kko.' ')) {
                    return $level;
                }
            }
        }

        // Cadangan: KKO terpanjang yang muncul sebagai kata utuh.
        $terbaik = null;
        $terpanjang = 0;

        foreach ($map as $level => $kkos) {
            foreach ($kkos as $kko) {
                if (mb_strlen($kko) > $terpanjang && preg_match('/\b'.preg_quote($kko, '/').'\b/u', $lower) === 1) {
                    $terpanjang = mb_strlen($kko);
                    $terbaik = $level;
                }
            }
        }

        return $terbaik;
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

    /**
     * Bentuk pembanding isi CP: huruf kecil dan spasi dirapatkan, agar
     * "Siswa mampu ..." dan "siswa mampu  ..." dianggap sama.
     */
    public static function normalisasiIsiCp(mixed $teks): string
    {
        $rapat = preg_replace('/\s+/u', ' ', trim((string) ($teks ?? '')));

        return mb_strtolower($rapat ?? '');
    }

    /**
     * Cari Master CP lain yang isinya sama: mapel, fase efektif, kelas, dan
     * deskripsi sama. Dipakai untuk menolak CP ganda saat simpan dan impor.
     */
    public static function duplikatMaster(array $data, ?int $kecualiId = null): ?self
    {
        $mapelId = isset($data['mapel_id']) && $data['mapel_id'] !== null ? (int) $data['mapel_id'] : null;
        $fase = self::faseEfektif($data['fase'] ?? null, $data['tingkat'] ?? null);
        $kelas = self::normalisasiKelas($data['tingkat'] ?? null);
        $isi = self::normalisasiIsiCp($data['deskripsi'] ?? null);

        if ($isi === '') {
            return null;
        }

        return static::query()->master()
            ->when($kecualiId !== null, fn ($q) => $q->whereKeyNot($kecualiId))
            ->when($mapelId === null, fn ($q) => $q->whereNull('mapel_id'), fn ($q) => $q->where('mapel_id', $mapelId))
            ->get(['id', 'kode', 'mapel_id', 'fase', 'tingkat', 'deskripsi'])
            ->first(function ($cp) use ($fase, $kelas, $isi) {
                return self::faseEfektif($cp->fase, $cp->tingkat) === $fase
                    && self::normalisasiKelas($cp->tingkat) === $kelas
                    && self::normalisasiIsiCp($cp->deskripsi) === $isi;
            });
    }

    /** Kelas angka saja yang dihitung; huruf fase lama di `tingkat` diabaikan. */
    private static function normalisasiKelas(mixed $tingkat): string
    {
        $t = trim((string) ($tingkat ?? ''));

        return ctype_digit($t) ? (string) (int) $t : '';
    }

    /*
     * ------------------------------------------------------------------
     * Penulisan ke tabel fisik (view union tidak bisa ditulis)
     * ------------------------------------------------------------------
     */

    /**
     * Tabel fisik tujuan tulis, dipilih dari peran baris.
     */
    protected function tabelFisik(): string
    {
        return $this->teacher_id === null ? 'capaian_pembelajaran' : 'tujuan_pembelajaran';
    }

    /**
     * Jalankan $cb dengan `$this->table` menunjuk tabel fisik sementara,
     * sehingga query yang dibangun di dalamnya memakai `from` yang benar.
     */
    private function denganTabelFisik(callable $cb): mixed
    {
        $asli = $this->table;
        $this->table = $this->tabelFisik();

        try {
            return $cb();
        } finally {
            $this->table = $asli;
        }
    }

    public function performInsert(Builder $query)
    {
        return $this->denganTabelFisik(fn () => parent::performInsert($this->newModelQuery()));
    }

    public function performUpdate(Builder $query)
    {
        return $this->denganTabelFisik(fn () => parent::performUpdate($this->newModelQuery()));
    }

    public function performDeleteOnModel()
    {
        return $this->denganTabelFisik(fn () => parent::performDeleteOnModel());
    }
}
