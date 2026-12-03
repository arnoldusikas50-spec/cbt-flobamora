<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'classroom_id',
        'nis',
        'nisn',
        'nik',
        'participant_number',
        'name',
        'gender',
        'religion',
        'birth_place',
        'birth_date',
        'address',
        'rt',
        'rw',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'phone',
        'initial_class',
        'entry_year',
        'previous_school',
        'status',
        'family_status',
        'child_order',
        'total_siblings',
        'weight',
        'height',
        'distance_to_school',
        'travel_time',
        'father_name',
        'father_job',
        'father_phone',
        'father_address',
        'father_education',
        'mother_name',
        'mother_job',
        'mother_phone',
        'mother_address',
        'mother_education',
        'guardian_name',
        'guardian_job',
        'guardian_phone',
        'guardian_address',
        'guardian_education',
        'photo',
        'dapodik_id',
        'is_active',
        'sync_uuid',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'child_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Nama siswa disimpan kapital agar konsisten dengan data Dapodik dan
     * pencarian/laporan tidak bergantung pada kapitalisasi input.
     */
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = $value === null
            ? null
            : mb_strtoupper(trim((string) $value));
    }

    /**
     * Simpan siswa, termasuk memulihkan baris yang sudah di-soft-delete.
     *
     * restore() mengosongkan deleted_at lalu menyimpan atribut yang sudah
     * diisi, sehingga baris lama dipakai ulang alih-alih digandakan (NIS-nya
     * masih menempati indeks unik).
     */
    public function saveOrRestore(): bool
    {
        return $this->trashed() ? (bool) $this->restore() : $this->save();
    }

    /**
     * Pesan konflik bila $column ('nis' atau 'participant_number') sudah dipakai
     * siswa lain, atau null bila nilainya masih bebas.
     *
     * Baris ter-soft-delete ikut diperiksa: deleted_at tidak mengosongkan
     * indeks uniknya, jadi menulis nilai yang sama akan gagal di tingkat SQL.
     */
    public static function identityConflictMessage(string $column, mixed $value, ?int $ignoreId = null): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : null;

        if ($value === null || $value === '') {
            return null;
        }

        $owner = static::withTrashed()
            ->where($column, $value)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->first();

        if ($owner === null) {
            return null;
        }

        $label = $column === 'nis' ? 'NIS' : 'Nomor peserta';

        if (! $owner->trashed()) {
            return "{$label} sudah digunakan oleh siswa lain.";
        }

        return $column === 'nis'
            ? 'NIS masih dipakai data siswa yang sudah dihapus. Pulihkan atau ubah NIS data tersebut lebih dulu.'
            : 'Nomor peserta masih dipakai data siswa yang sudah dihapus. Pulihkan atau ubah nomor tersebut lebih dulu.';
    }

    /**
     * Aksesor kompatibilitas CI4
     */
    public function getFotoUrlAttribute(): string
    {
        return $this->photo ? asset($this->photo) : asset('assets/img/siswa_sm.png');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            '1' => 'Aktif',
            '2' => 'Lulus',
            '3' => 'Pindah',
            '4' => 'Keluar',
            default => 'Aktif',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            '1' => 'success',
            '2' => 'primary',
            '3' => 'warning',
            '4' => 'danger',
            default => 'neutral',
        };
    }

    public function getHpAttribute(): ?string
    {
        return $this->attributes['phone'] ?? null;
    }

    public function getJenisKelaminAttribute(): ?string
    {
        return $this->attributes['gender'] ?? 'L';
    }

    public function getTanggalLahirAttribute()
    {
        return $this->attributes['birth_date'] ?? null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function studentExamAllocations(): HasMany
    {
        return $this->hasMany(StudentExamAllocation::class);
    }

    public function examAllocation()
    {
        return $this->hasOne(StudentExamAllocation::class)->latestOfMany();
    }
}
