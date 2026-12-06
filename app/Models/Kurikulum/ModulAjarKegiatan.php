<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris langkah kegiatan pembelajaran (awal, inti, selingan, penutup) pada satu pertemuan.
 */
class ModulAjarKegiatan extends Model
{
    protected $table = 'modul_ajar_kegiatan';

    protected $fillable = [
        'pertemuan_id',
        'urutan',
        'jenis',
        'tahap',
        'pengalaman',
        'menit',
        'isi',
        'disetujui',
        'usang',
    ];

    protected $casts = [
        'pertemuan_id' => 'integer',
        'urutan' => 'integer',
        'menit' => 'integer',
        'isi' => 'array',
        'disetujui' => 'boolean',
        'usang' => 'boolean',
    ];

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(ModulAjarPertemuan::class, 'pertemuan_id');
    }
}
