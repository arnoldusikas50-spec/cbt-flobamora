<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KepanitiaanSusunan extends Model
{
    use HasFactory;

    protected $table = 'cbt_kepanitiaan_susunan';

    protected $fillable = [
        'kepanitiaan_id',
        'kelompok',
        'kode',
        'tugas_kepanitiaan',
        'anggota_ids',
        'uraian_tugas',
        'urutan',
    ];

    protected $casts = [
        'anggota_ids' => 'array',
        'uraian_tugas' => 'array',
        'urutan' => 'integer',
    ];

    public function kepanitiaan(): BelongsTo
    {
        return $this->belongsTo(Kepanitiaan::class, 'kepanitiaan_id');
    }
}
