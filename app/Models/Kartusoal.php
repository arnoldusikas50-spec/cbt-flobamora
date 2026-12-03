<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Kartusoal extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cbt_kartu_soal';

    protected $fillable = [
        'judul',
        'deskripsi',
        'subject_id',
        'teacher_id',
        'level',
        'academic_year_id',
        'academic_semester_id',
        'exam_type_id',
        'created_by',
        'updated_by',
        'status',
        'submitted_at',
        'approved_at',
        'approval_note',
        'sync_uuid',
    ];

    protected $casts = [
        'status' => 'string',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'subject_id' => 'integer',
        'teacher_id' => 'integer',
        'academic_year_id' => 'integer',
        'academic_semester_id' => 'integer',
        'exam_type_id' => 'integer',
        'sync_uuid' => 'string',
    ];

    protected static function booted(): void
    {
        // sync_uuid dipakai endpoint hapus (uuid) — isi otomatis bila pembuatan
        // lewat jalur yang tidak mengesetnya (mis. impor ETL).
        static::creating(function (Kartusoal $kartu) {
            if (blank($kartu->sync_uuid)) {
                $kartu->sync_uuid = (string) Str::uuid();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class, 'academic_semester_id');
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class, 'exam_type_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KartusoalItem::class, 'kartu_soal_id')->orderBy('nomor');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(KartusoalAudit::class, 'kartu_soal_id')->latest('waktu');
    }

    public function questionBanks(): HasMany
    {
        return $this->hasMany(QuestionBank::class, 'kartu_soal_id');
    }

    /**
     * Paket soal (bank) yang lahir dari kartu ini, berhuruf A/B/C untuk layar cetak.
     * Port getPaketBanksForKartu CI4: huruf diambil dari pola kode/nama selama tidak
     * bentrok, sisanya diisi berurutan menurut urutan kode bank.
     *
     * @return array<int, array{id:int,code:string,name:string,label:string,letter:string,question_count:int}>
     */
    public function paketBanks(): array
    {
        $banks = $this->questionBanks()->withCount('questions')->orderBy('code')->orderBy('id')->get();
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

        $hint = [];
        foreach ($banks as $idx => $bank) {
            $kode = strtoupper(trim((string) $bank->code));
            $nama = (string) $bank->name;

            if (preg_match('/-([A-Z])$/i', $kode, $m) === 1) {
                $hint[$idx] = strtoupper($m[1]);
            } elseif (preg_match('/PAKET[-_]?(\d+|[A-Z])$/i', $kode, $m) === 1) {
                $nilai = strtoupper($m[1]);
                $hint[$idx] = is_numeric($nilai) ? ($alphabet[(int) $nilai - 1] ?? null) : $nilai;
            } elseif (preg_match('/paket(?:\s+soal)?\s+([A-Z])\b/i', $nama, $m) === 1) {
                $hint[$idx] = strtoupper($m[1]);
            } else {
                $hint[$idx] = null;
            }
        }

        $terpakai = [];
        $urutan = 0;
        $hasil = [];

        foreach ($banks as $idx => $bank) {
            $huruf = $hint[$idx];

            if ($huruf === null || in_array($huruf, $terpakai, true)) {
                while ($urutan < strlen($alphabet) && in_array($alphabet[$urutan], $terpakai, true)) {
                    $urutan++;
                }
                $huruf = $urutan < strlen($alphabet) ? $alphabet[$urutan] : 'P'.($urutan + 1);
                $urutan++;
            }

            $terpakai[] = $huruf;
            $nama = trim((string) $bank->name);
            $label = preg_replace('/^paket\s+(?:soal\s+)?[A-Z]\s*[-–]\s*/iu', '', $nama);

            $hasil[] = [
                'id' => (int) $bank->id,
                'code' => (string) $bank->code,
                'name' => $nama !== '' ? $nama : (string) $bank->code,
                'label' => trim((string) $label) !== '' ? trim((string) $label) : (string) $bank->code,
                'letter' => $huruf,
                'question_count' => (int) $bank->questions_count,
            ];
        }

        return $hasil;
    }

    /**
     * Butir yang tercetak pada satu paket: soal milik bank itu, berurutan nomor, masing-masing
     * membawa metadata kisi-kisi item yang menautkannya (cocok id soal, lalu cocok nomor).
     * Item kisi yang tidak terwakili di bank ini sengaja tidak tampil — cetak paket harus
     * menunjukkan isi paket, bukan seluruh kartu.
     *
     * @return Collection<int, KartusoalItem>
     */
    public function paketRows(int $bankId): Collection
    {
        $items = $this->items;
        $berdasarkanSoal = $items->whereNotNull('soal_id')->keyBy('soal_id');
        // Item kisi yang menaut bank lain (salinan paket) tetap terpakai: cocokkan nomor.
        $berdasarkanNomor = $items->keyBy('nomor');

        return Question::where('question_bank_id', $bankId)
            ->orderBy('number')
            ->orderBy('id')
            ->get()
            ->map(function (Question $soal) use ($berdasarkanSoal, $berdasarkanNomor): KartusoalItem {
                $meta = $berdasarkanSoal->get($soal->id) ?: $berdasarkanNomor->get((int) $soal->number);

                if ($meta) {
                    return $meta;
                }

                $baru = new KartusoalItem([
                    'question_type' => $soal->question_type?->value,
                    'nomor' => $soal->number,
                ]);

                return $baru->setRelation('soal', $soal);
            });
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeAwaitingApproval($query)
    {
        return $query->whereIn('status', ['submitted', 'revision']);
    }

    /**
     * Jumlah butir rencana per jenis soal (kunci QuestionType), dihitung dari item kartu.
     */
    public function plannedCountsByType(): array
    {
        $counts = ['pg' => 0, 'pgk' => 0, 'jodohkan' => 0, 'isian' => 0, 'esai' => 0];

        foreach ($this->items as $item) {
            $counts[self::quotaKey($item->resolved_question_type)]++;
        }

        return $counts;
    }

    /**
     * Jenis soal di luar lima kuota yang dikenal dihitung sebagai PG.
     *
     * pgkk hanyalah subtipe PG Kompleks (sama-sama jenis 2 di skema CI4), jadi kuota
     * butirnya dipakai bersama dari bucket 'pgk'.
     */
    public static function quotaKey(string $type): string
    {
        if ($type === 'pgkk') {
            return 'pgk';
        }

        return in_array($type, ['pg', 'pgk', 'jodohkan', 'isian', 'esai'], true) ? $type : 'pg';
    }

    /**
     * Bentuk quota_config bank soal dari jumlah butir per jenis,
     * setara pengisian kolom kuota di CI4 generateBankFromKartu.
     */
    public static function quotaConfigFromCounts(array $counts): array
    {
        $labels = [
            'pg' => 'pg',
            'pgk' => 'kompleks',
            'jodohkan' => 'jodohkan',
            'isian' => 'isian',
            'esai' => 'esai',
        ];

        $quota = ['opsi' => 5];

        foreach ($labels as $type => $label) {
            $count = (int) ($counts[$type] ?? 0);
            $quota["jml_{$label}"] = $count;
            $quota["tampil_{$label}"] = $count;
            $quota["bobot_{$label}"] = $count > 0 ? 100 : 0;
        }

        return $quota;
    }

    public function quotaConfigFromItems(): array
    {
        return self::quotaConfigFromCounts($this->plannedCountsByType());
    }
}
