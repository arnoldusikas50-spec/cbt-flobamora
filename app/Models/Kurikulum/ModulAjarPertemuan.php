<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pertemuan dalam modul ajar dengan JP sesuai blok jadwal guru.
 */
class ModulAjarPertemuan extends Model
{
    protected $table = 'modul_ajar_pertemuan';

    protected $fillable = [
        'modul_ajar_id',
        'nomor',
        'judul',
        'jp',
        'catatan_antar_pertemuan',
        'estimasi_menit_mandiri',
    ];

    protected $casts = [
        'modul_ajar_id' => 'integer',
        'nomor' => 'integer',
        'jp' => 'integer',
        'estimasi_menit_mandiri' => 'integer',
    ];

    public function modulAjar(): BelongsTo
    {
        return $this->belongsTo(ModulAjar::class, 'modul_ajar_id');
    }

    public function unitMateri(): BelongsToMany
    {
        return $this->belongsToMany(ModulAjarUnitMateri::class, 'modul_ajar_pertemuan_unit', 'pertemuan_id', 'unit_materi_id');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(ModulAjarKegiatan::class, 'pertemuan_id')->orderBy('urutan');
    }
}
