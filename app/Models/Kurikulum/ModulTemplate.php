<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;

/**
 * Registri template modul ajar / RPM berbasis data.
 */
class ModulTemplate extends Model
{
    protected $table = 'modul_template';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'struktur',
        'kerangka_profil',
        'docx_template_path',
        'exporter',
        'aktif',
    ];

    protected $casts = [
        'struktur' => 'array',
        'aktif' => 'boolean',
    ];
}
