<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PraktikRubrik extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_rubrik';

    protected $fillable = [
        'praktik_id',
        'kode_kriteria',
        'nama_kriteria',
        'deskripsi',
        'bobot_persen',
        'tipe_penilaian',
        'dimensi_penilaian',
        'tahap_penilaian',
        'izinkan_revisi',
        'maksimum_revisi',
        'urutan',
    ];

    protected $casts = [
        'bobot_persen' => 'decimal:2',
        'izinkan_revisi' => 'boolean',
        'maksimum_revisi' => 'integer',
        'urutan' => 'integer',
    ];

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function levels(): HasMany
    {
        return $this->hasMany(PraktikRubrikLevel::class, 'rubrik_id')->orderBy('level');
    }
}
