<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikMultiAssessor extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_multi_assessor';

    protected $fillable = [
        'hasil_id',
        'praktik_id',
        'siswa_id',
        'assessor_id',
        'nilai_manual',
        'rincian_nilai_rubrik',
        'feedback',
        'bobot_penilai',
        'status_penilaian',
        'waktu_penilaian',
    ];

    protected $casts = [
        'nilai_manual' => 'decimal:2',
        'rincian_nilai_rubrik' => 'array',
        'bobot_penilai' => 'decimal:2',
        'waktu_penilaian' => 'datetime',
    ];

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(PraktikHasil::class, 'hasil_id');
    }

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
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
