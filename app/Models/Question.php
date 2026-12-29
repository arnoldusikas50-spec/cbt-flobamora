<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question_bank_id',
        'parent_id',
        'question_type',
        'number',
        'display_order',
        'tampilkan',
        'status',
        'stimulus',
        'simulation_url',
        'interaction_type',
        'interaction_data',
        'content',
        'audio_file',
        'options',
        'answer_key',
        'weight',
        'difficulty',
        'bloom_level',
        'competency_target',
        'dimensi_survei',
        'arah_pernyataan',
        'tujuan_pembelajaran_id',
        'facility_index',
        'discrimination_index',
        'point_biserial',
        'rasch_difficulty',
        'irt_model',
        'a_param',
        'b_param',
        'c_param',
        'a_se',
        'b_se',
        'c_se',
        'last_analyzed_at',
        'analysis_schedule_id',
        'soal_hash',
        'sync_uuid',
    ];

    protected $casts = [
        'question_type' => QuestionType::class,
        'tampilkan' => 'boolean',
        'status' => 'string',
        'options' => 'array',
        'answer_key' => 'array',
        'interaction_data' => 'array',
        'weight' => 'decimal:2',
        'number' => 'integer',
        'parent_id' => 'integer',
        'display_order' => 'integer',
        'difficulty' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
        'facility_index' => 'decimal:4',
        'discrimination_index' => 'decimal:4',
        'point_biserial' => 'decimal:4',
        'rasch_difficulty' => 'decimal:4',
        'irt_model' => 'string',
        'a_param' => 'decimal:4',
        'b_param' => 'decimal:4',
        'c_param' => 'decimal:4',
        'a_se' => 'decimal:4',
        'b_se' => 'decimal:4',
        'c_se' => 'decimal:4',
        'last_analyzed_at' => 'datetime',
        'analysis_schedule_id' => 'integer',
    ];

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('display_order')->orderBy('number');
    }

    public function isItemSetParent(): bool
    {
        return $this->parent_id === null && (trim((string) $this->stimulus) !== '' || $this->children()->exists());
    }

    public function isSurvey(): bool
    {
        return $this->question_type instanceof QuestionType && $this->question_type->isSurvey();
    }

    /**
     * Normalisasi opsi butir survei ke daftar seragam [{kode, label, indeks}].
     *
     * @return array<int, array{kode: string, label: string, indeks: ?int}>
     */
    public function opsiSurveiNormal(): array
    {
        $raw = is_array($this->options) ? $this->options : [];
        if ($raw === []) {
            $preset = \App\Support\SurveiDimensi::presetOpsi();
            $tipe = $this->question_type instanceof QuestionType ? $this->question_type->value : (string) $this->question_type;
            $raw = $preset[$tipe] ?? [];
        }

        $hasil = [];
        $no = 1;
        foreach ($raw as $kode => $val) {
            if (is_array($val)) {
                $label = trim((string) ($val['label'] ?? $val['teks'] ?? ''));
                $indeks = isset($val['indeks']) && is_numeric($val['indeks']) ? (int) $val['indeks'] : null;
            } else {
                $label = trim((string) $val);
                $indeks = $no;
            }
            if ($label === '') {
                continue;
            }
            $hasil[] = [
                'kode' => strtoupper(trim((string) $kode)),
                'label' => $label,
                'indeks' => $indeks,
            ];
            $no++;
        }

        return $hasil;
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        // Tanpa global scope: baris master CP harus tetap resolve (541 rujukan
        // existing menunjuk master, lihat docs/ANALISIS_REKOMENDASI_MODUL_TP.md §4 F2).
        return $this->belongsTo(CapaianPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    /**
     * Hanya butir yang boleh dikirim ke ujian. Butir yang tersimpan tapi tidak
     * dipilih (tampilkan = 0) tetap ada di bank dan tetap tercetak di kartu soal,
     * hanya tidak pernah muncul di jadwal.
     */
    public function scopeDitampilkan(Builder $query): Builder
    {
        return $query->where('tampilkan', true);
    }

    /**
     * Bentuk menjodohkan yang sudah dinormalkan: daftar kiri, kumpulan kanan, dan
     * kunci per baris. Dipakai layar ujian, tabel butir, editor, dan layar tinjauan
     * supaya semuanya membaca aturan yang sama.
     *
     * @return array{model:string,type:string,kiri:array<int,string>,kanan:array<int,string>,kunci:array<int,array<int,string>>}
     */
    public function menjodohkan(): array
    {
        return KunciMenjodohkan::normalisasi($this->answer_key);
    }

    /**
     * Payload butir menjodohkan untuk layar ujian siswa: baris kiri + kumpulan
     * pilihan kanan, tanpa kunci per baris.
     *
     * @return array{type:string,model:string,rows:array<int, array{no:int, text:string}>,pool:array<int, array{kode:string, text:string}>,terpilih:array<string, array<int, string>>}
     */
    public function tampilanMenjodohkan(bool $acak, string $benih, mixed $terjawab = null): array
    {
        return KunciMenjodohkan::tampilanSiswa($this->menjodohkan(), $terjawab, $acak, $benih);
    }

    /**
     * Pernyataan butir Benar/Salah (pgkk) beserta kuncinya, dibaca lewat layanan
     * yang sama dengan penilai supaya editor, tabel butir, dan layar penilaian
     * tidak punya aturan sendiri.
     *
     * @return array<int, array{kode: string, teks: string, kunci: ?string}>
     */
    public function pernyataanBenarSalah(): array
    {
        return KunciBenarSalah::pernyataan($this->options, $this->answer_key);
    }

    /**
     * Butir Benar/Salah per pernyataan (pgkk)? Tipe ini berbagi nomor jenis lama
     * dengan PG Kompleks, jadi pemeriksaan bentuk kunci tidak boleh memakai angka.
     */
    public function adalahBenarSalah(): bool
    {
        return $this->question_type === QuestionType::TRUE_FALSE_MATRIX;
    }

    /**
     * Kunci pgkk sebagai peta huruf → 'B'|'S', untuk prefill editor.
     *
     * @return array<string, string>
     */
    public function petaKunciBenarSalah(): array
    {
        $peta = [];
        foreach ($this->pernyataanBenarSalah() as $satu) {
            if ($satu['kunci'] !== null) {
                $peta[$satu['kode']] = $satu['kunci'];
            }
        }

        return $peta;
    }

    /**
     * Payload butir pgkk untuk layar ujian siswa: pernyataan + jawaban tersimpan,
     * tanpa kunci.
     *
     * @return array{pernyataan: array<int, array{kode: string, teks: string}>, terpilih: array<string, string>, total: int}
     */
    public function tampilanBenarSalah(mixed $terjawab = null): array
    {
        return KunciBenarSalah::tampilanSiswa($this->pernyataanBenarSalah(), $terjawab);
    }

    /**
     * Pasangan kiri-kanan butir menjodohkan, untuk tampilan dan editor.
     *
     * Butir buatan editor menyimpannya di options sebagai ['left' => [...], 'right' => [...]].
     * Butir warisan/impor lama hanya punya matriks jawaban di answer_key['jawaban']:
     * baris pertama = daftar nama kolom, baris berikutnya = [nama baris, 1/0 per kolom].
     * Tanpa pembacaan matriks ini, butir tersebut tampil tanpa opsi sama sekali.
     *
     * @return array{left: array<int, string>, right: array<int, string>}
     */
    public function pasanganMenjodohkan(): array
    {
        $opsi = is_array($this->options) ? $this->options : [];

        if (array_key_exists('left', $opsi) || array_key_exists('right', $opsi)) {
            return [
                'left' => array_values((array) ($opsi['left'] ?? [])),
                'right' => array_values((array) ($opsi['right'] ?? [])),
            ];
        }

        $normal = $this->menjodohkan();

        $kanan = [];
        foreach ($normal['kunci'] as $kodeList) {
            $kanan[] = implode(', ', $kodeList);
        }

        return ['left' => array_values($normal['kiri']), 'right' => $kanan];
    }
}
