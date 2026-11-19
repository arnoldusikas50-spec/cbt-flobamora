<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikRubrikLevel extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_rubrik_level';

    protected $fillable = [
        'rubrik_id',
        'level',
        'nama_level',
        'deskripsi',
        'nilai_min',
        'nilai_max',
        'indikator_otomatis',
    ];

    protected $casts = [
        'level' => 'integer',
        'nilai_min' => 'decimal:2',
        'nilai_max' => 'decimal:2',
        'indikator_otomatis' => 'array',
    ];

    public function rubrik(): BelongsTo
    {
        return $this->belongsTo(PraktikRubrik::class, 'rubrik_id');
    }
}
