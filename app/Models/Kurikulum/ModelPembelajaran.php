<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;

/**
 * Pustaka model pembelajaran dengan sintaks baku yang dibungkus pengalaman belajar.
 */
class ModelPembelajaran extends Model
{
    protected $table = 'model_pembelajaran';

    protected $fillable = [
        'kode',
        'nama',
        'sintaks',
        'cocok_untuk',
        'sumber_sintaks',
        'diverifikasi',
    ];

    protected $casts = [
        'sintaks' => 'array',
        'diverifikasi' => 'boolean',
    ];
}
