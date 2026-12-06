<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Unit materi sebagai dasar penghitungan alokasi waktu berbasis kompleksitas & jenis.
 */
class ModulAjarUnitMateri extends Model
{
    protected $table = 'modul_ajar_unit_materi';

    protected $fillable = [
        'modul_ajar_id',
        'tujuan_pembelajaran_id',
        'urutan',
        'uraian',
        'jenis',
        'kompleksitas',
        'estimasi_jp_ai',
        'jp',
        'dikunci_guru',
    ];

    protected $casts = [
        'modul_ajar_id' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
        'urutan' => 'integer',
        'kompleksitas' => 'integer',
        'estimasi_jp_ai' => 'decimal:1',
        'jp' => 'integer',
        'dikunci_guru' => 'boolean',
    ];

    public function modulAjar(): BelongsTo
    {
        return $this->belongsTo(ModulAjar::class, 'modul_ajar_id');
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    public function pertemuan(): BelongsToMany
    {
        return $this->belongsToMany(ModulAjarPertemuan::class, 'modul_ajar_pertemuan_unit', 'unit_materi_id', 'pertemuan_id');
    }
}
