<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot TP yang dicakup dalam satu modul ajar beserta salinan JP dari ATP.
 */
class ModulAjarTp extends Model
{
    protected $table = 'modul_ajar_tp';

    public $timestamps = false;

    protected $fillable = [
        'modul_ajar_id',
        'tujuan_pembelajaran_id',
        'urutan',
        'jp_atp',
        'jp_usulan',
        'alasan_penyesuaian',
    ];

    protected $casts = [
        'modul_ajar_id' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
        'urutan' => 'integer',
        'jp_atp' => 'integer',
        'jp_usulan' => 'integer',
    ];

    public function modulAjar(): BelongsTo
    {
        return $this->belongsTo(ModulAjar::class, 'modul_ajar_id');
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }
}
