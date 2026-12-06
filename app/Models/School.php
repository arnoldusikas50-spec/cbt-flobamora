<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'npsn',
        'jenjang',
        'address',
        'kota_tanda_tangan',
        'potensi_lokal',
        'lingkungan_belajar',
        'sarana_digital',
        'menit_per_jp',
        'maks_jp_per_pertemuan',
        'headmaster_name',
        'headmaster_nip',
        'sync_uuid',
    ];

    protected $casts = [
        'sarana_digital' => 'array',
        'menit_per_jp' => 'integer',
        'maks_jp_per_pertemuan' => 'integer',
    ];
}
