<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lampiran modul ajar (diagnostik, rubrik, materi, LKPD, media, remedial, pengayaan).
 */
class ModulAjarLampiran extends Model
{
    protected $table = 'modul_ajar_lampiran';

    protected $fillable = [
        'modul_ajar_id',
        'jenis',
        'judul',
        'isi',
        'disetujui',
    ];

    protected $casts = [
        'modul_ajar_id' => 'integer',
        'isi' => 'array',
        'disetujui' => 'boolean',
    ];

    public function modulAjar(): BelongsTo
    {
        return $this->belongsTo(ModulAjar::class, 'modul_ajar_id');
    }
}
