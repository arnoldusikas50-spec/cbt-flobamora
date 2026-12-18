<?php

namespace App\Models\Kurikulum;

use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
use App\Models\Concerns\BerjejakAudit;
use App\Models\IndikatorSoal;
use App\Models\KartusoalItem;
use App\Models\NilaiGuru;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tujuan Pembelajaran milik satu guru pada satu mapel dan periode.
 *
 * Sejak fase 4 (contract) TP punya tabel fisik sendiri `tujuan_pembelajaran`.
 * Model `CapaianPembelajaran` tetap menjadi model baca union (VIEW
 * `v_cakupan_pembelajaran`) sehingga 542 rujukan yang menunjuk baris master CP
 * tetap resolve — keputusan R1 fase 1, lihat
 * docs/ANALISIS_REKOMENDASI_MODUL_TP.md §4 F2.
 *
 * Scope peran tetap eksplisit: `tp()` / `milikGuru()` / `aktif()`. **Tanpa
 * global scope** — model ini hanya memuat baris TP, tetapi scope tetap
 * dipertahankan sebagai penjaga kontrak query domain.
 *
 * @internal Query domain wajib lewat TujuanGuruService, atau diawali `->tp()` /
 *           `->milikGuru()`. Relasi `KartusoalItem`, `Question`, dan `NilaiGuru`
 *           sengaja menunjuk `CapaianPembelajaran` (view union) supaya baris
 *           master tetap resolve.
 */
class TujuanPembelajaran extends Model
{
    use BerjejakAudit;

    protected $table = 'tujuan_pembelajaran';

    /**
     * 8 Dimensi Profil Lulusan (Pembelajaran Mendalam) — selaras dengan DimensiProfilSeeder.
     */
    public const DIMENSI_PROFIL_LULUSAN = [
        'Keimanan dan Ketakwaan kepada Tuhan YME',
        'Kewargaan',
        'Penalaran Kritis',
        'Kreativitas',
        'Kolaborasi',
        'Kemandirian',
        'Kesehatan',
        'Komunikasi',
    ];

    /** Kolom TP dipakai bersama CapaianPembelajaran ditambah kolom khusus perangkat ajar. */
    protected $fillable = [
        ...CapaianPembelajaran::KOLOM_TP,
        'materi_esensial',
        'dimensi_profil',
        'kktp_rubrik',
        'pengalaman_belajar',
    ];

    protected $casts = [
        ...CapaianPembelajaran::CASTS,
        'dimensi_profil' => 'array',
        'kktp_rubrik' => 'array',
        'pengalaman_belajar' => 'array',
    ];

    /**
     * Daftar nama Dimensi Profil Lulusan yang tertaut pada TP ini.
     *
     * @return array<int, string>
     */
    public function dimensiProfilList(): array
    {
        return self::normalisasiDimensiList($this->dimensi_profil);
    }

    /**
     * @return array<int, string>
     */
    public static function normalisasiDimensiList(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : preg_split('/\s*[;|,]\s*/u', $raw, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! is_array($raw)) {
            return [];
        }

        $resmi = self::DIMENSI_PROFIL_LULUSAN;
        $hasil = [];

        foreach ($raw as $item) {
            $teks = trim((string) (is_array($item) ? ($item['dimensi'] ?? $item['nama'] ?? '') : $item));
            if ($teks === '') {
                continue;
            }
            $cocok = null;
            $teksLower = mb_strtolower($teks);
            foreach ($resmi as $namaResmi) {
                $resmiLower = mb_strtolower($namaResmi);
                if ($resmiLower === $teksLower || str_contains($resmiLower, $teksLower) || str_contains($teksLower, $resmiLower)) {
                    $cocok = $namaResmi;
                    break;
                }
            }
            if ($cocok === null && str_contains($teksLower, 'iman')) {
                $cocok = 'Keimanan dan Ketakwaan kepada Tuhan YME';
            }
            $nilai = $cocok ?? $teks;
            if (! in_array($nilai, $hasil, true)) {
                $hasil[] = $nilai;
            }
        }

        return $hasil;
    }

    /**
     * Rubrik KKTP 4 level terstruktur dengan nilai aman untuk tampilan/ekspor.
     *
     * @return array{belum_layak: string, layak: string, cakap: string, mahir: string, teknik_asesmen: string}
     */
    public function kktpRubrikTerstruktur(): array
    {
        $r = is_array($this->kktp_rubrik) ? $this->kktp_rubrik : [];

        return [
            'belum_layak' => trim((string) ($r['belum_layak'] ?? $r['belum'] ?? '')),
            'layak' => trim((string) ($r['layak'] ?? '')),
            'cakap' => trim((string) ($r['cakap'] ?? '')),
            'mahir' => trim((string) ($r['mahir'] ?? '')),
            'teknik_asesmen' => trim((string) ($r['teknik_asesmen'] ?? $r['teknik'] ?? '')),
        ];
    }

    /**
     * Format teks ringkas KKTP 4 level untuk mengisi `kriteria_ketercapaian`.
     *
     * @param  array<string, mixed>  $rubrik
     */
    public static function formatKktpRubrikTeks(array $rubrik): string
    {
        $bagian = [];
        $peta = [
            'Belum Layak' => trim((string) ($rubrik['belum_layak'] ?? $rubrik['belum'] ?? '')),
            'Layak' => trim((string) ($rubrik['layak'] ?? '')),
            'Cakap' => trim((string) ($rubrik['cakap'] ?? '')),
            'Mahir' => trim((string) ($rubrik['mahir'] ?? '')),
        ];
        foreach ($peta as $label => $isi) {
            if ($isi !== '') {
                $bagian[] = "{$label}: {$isi}";
            }
        }
        $teknik = trim((string) ($rubrik['teknik_asesmen'] ?? $rubrik['teknik'] ?? ''));
        if ($teknik !== '') {
            $bagian[] = "Teknik Asesmen: {$teknik}";
        }

        return implode("\n", $bagian);
    }

    /**
     * Pengalaman belajar Pembelajaran Mendalam terstruktur pada TP ini.
     *
     * @return array{topik: string, memahami: string, mengaplikasikan: string, merefleksikan: string, kemitraan: string}
     */
    public function pengalamanBelajarTerstruktur(): array
    {
        $p = is_array($this->pengalaman_belajar) ? $this->pengalaman_belajar : [];

        return [
            'topik' => trim((string) ($p['topik'] ?? $this->materi_pokok ?? $this->materi_esensial ?? '')),
            'memahami' => trim((string) ($p['memahami'] ?? '')),
            'mengaplikasikan' => trim((string) ($p['mengaplikasikan'] ?? '')),
            'merefleksikan' => trim((string) ($p['merefleksikan'] ?? '')),
            'kemitraan' => trim((string) ($p['kemitraan'] ?? '')),
        ];
    }

    /*
     * Scope peran di bawah ini pengganti global scope (§3.5 rencana fase 1): setiap
     * query domain wajib memanggil salah satunya secara eksplisit.
     */

    /** Hanya baris TP, tanpa master CP. */
    public function scopeTp(Builder $query): Builder
    {
        return $query->whereNotNull('teacher_id');
    }

    public function scopeMilikGuru(Builder $query, int $teacherId): Builder
    {
        return $query->where('teacher_id', $teacherId);
    }

    /** TP yang boleh dipakai butir soal dan kartu soal: aktif dan sudah disetujui. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'approved');
    }

    /**
     * Semester efektif TP: alokasi ATP bila ada (0 dianggap belum
     * dialokasikan), lalu semester asal. Dipakai filter tampilan sekaligus
     * penomoran kode agar keduanya melihat kelompok TP yang sama.
     */
    public function scopeSemesterEfektif(Builder $query, int $semesterId): Builder
    {
        return $query->whereRaw('COALESCE(NULLIF(atp_semester_id, 0), academic_semester_id) = ?', [$semesterId]);
    }

    /** CP master asal TP ini. */
    public function cp(): BelongsTo
    {
        return $this->belongsTo(CapaianPembelajaran::class, 'cp_id');
    }

    /** Elemen CP terkait. */
    public function elemen(): BelongsTo
    {
        return $this->belongsTo(CpElemen::class, 'elemen_id');
    }

    public function kartuItems(): HasMany
    {
        return $this->hasMany(KartusoalItem::class, 'tujuan_pembelajaran_id');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Question::class, 'tujuan_pembelajaran_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiGuru::class, 'tujuan_pembelajaran_id');
    }

    public function indikatorSoal(): HasMany
    {
        return $this->hasMany(IndikatorSoal::class, 'tujuan_pembelajaran_id');
    }

    public function modulAjarTp(): HasMany
    {
        return $this->hasMany(ModulAjarTp::class, 'tujuan_pembelajaran_id');
    }

    /** Baris tautan unit Sebaran Materi yang menunjuk TP ini. */
    public function sebaranLinks(): HasMany
    {
        return $this->hasMany(SebaranMateriTp::class, 'tujuan_pembelajaran_id');
    }

    public function modulAjar(): BelongsToMany
    {
        return $this->belongsToMany(ModulAjar::class, 'modul_ajar_tp', 'tujuan_pembelajaran_id', 'modul_ajar_id')
            ->withPivot(['urutan', 'jp_atp', 'jp_usulan', 'alasan_penyesuaian']);
    }

    /*
     * Relasi identitas TP. Dipertahankan setara CapaianPembelajaran supaya aksi yang
     * mengembalikan model TP bisa `->load('subject')` dan tampilan/serialisasi JSON
     * tidak berubah. Pindah ke trait bersama kalau 1C menambah pemakaian.
     */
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

    /**
     * TP turunan. Jarang terpakai karena `cp_id` biasanya menunjuk master CP,
     * tetapi pemeriksaan `isUsed()` harus tetap setara dengan model lama.
     */
    public function turunan(): HasMany
    {
        return $this->hasMany(self::class, 'cp_id');
    }

    /**
     * Setara `CapaianPembelajaran::isUsed()`. Sejak 1B jalur tulis dan 1C jalur baca TP
     * memakai model ini; salinan di model lama dipertahankan karena baris master CP tetap
     * dibaca lewat sana.
     */
    public function isUsed(): bool
    {
        return $this->kartuItems()->exists()
            || $this->soal()->exists()
            || $this->nilai()->exists()
            || $this->turunan()->exists()
            || $this->modulAjarTp()->exists()
            || $this->sebaranLinks()->exists();
    }
}
