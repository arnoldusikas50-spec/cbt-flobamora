<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;

/**
 * Master dimensi profil lulusan (Pembelajaran Mendalam) atau P5.
 */
class DimensiProfil extends Model
{
    protected $table = 'dimensi_profil';

    protected $fillable = [
        'kerangka',
        'nama',
        'deskripsi',
    ];
}
