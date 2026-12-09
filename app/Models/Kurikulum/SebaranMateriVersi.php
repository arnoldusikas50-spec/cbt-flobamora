<?php

namespace App\Models\Kurikulum;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot dokumen Sebaran Materi sebelum regenerate atau pemulihan versi.
 *
 * Versi bersifat append-only; tidak ada pembaruan baris versi. `meta` ikut
 * disimpan agar hasil kalibrasi JP pada saat snapshot tetap dapat diaudit.
 */
class SebaranMateriVersi extends Model
{
    protected $table = 'sebaran_materi_versi';

    protected $fillable = [
        'sebaran_id',
        'user_id',
        'nama_dokumen',
        'rpe_data',
        'materi_units',
        'meta',
        'alasan',
    ];

    protected $casts = [
        'sebaran_id' => 'integer',
        'user_id' => 'integer',
        'rpe_data' => 'array',
        'materi_units' => 'array',
        'meta' => 'array',
    ];

    public function sebaran(): BelongsTo
    {
        return $this->belongsTo(SebaranMateri::class, 'sebaran_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jumlahUnit(): int
    {
        return count((array) ($this->materi_units ?? []));
    }
}
