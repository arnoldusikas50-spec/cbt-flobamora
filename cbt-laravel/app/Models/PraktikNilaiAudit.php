<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikNilaiAudit extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_nilai_audit';

    protected $fillable = [
        'praktik_id',
        'hasil_id',
        'siswa_id',
        'assessor_id',
        'tipe_aksi',
        'field_yang_diubah',
        'nilai_lama',
        'nilai_baru',
        'rincian_lama',
        'rincian_baru',
        'alasan_perubahan',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'nilai_lama' => 'decimal:2',
        'nilai_baru' => 'decimal:2',
        'rincian_lama' => 'array',
        'rincian_baru' => 'array',
    ];

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(PraktikHasil::class, 'hasil_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'siswa_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
