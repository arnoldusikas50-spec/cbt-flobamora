<?php

namespace App\Models\Kurikulum;

use App\Models\CapaianPembelajaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CpElemen extends Model
{
    protected $table = 'cp_elemen';

    protected $fillable = ['capaian_pembelajaran_id', 'nama', 'teks', 'urutan'];

    protected $casts = [
        'capaian_pembelajaran_id' => 'integer',
        'urutan' => 'integer',
    ];

    public function capaianPembelajaran(): BelongsTo
    {
        return $this->belongsTo(CapaianPembelajaran::class, 'capaian_pembelajaran_id');
    }

    public function tujuanPembelajaran(): HasMany
    {
        return $this->hasMany(TujuanPembelajaran::class, 'elemen_id');
    }
}
