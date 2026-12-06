<?php

namespace App\Models\Kurikulum;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Siklus pengesahan tanda tangan basah (cetak → tanda tangan di kertas → unggah scan).
 */
class Pengesahan extends Model
{
    protected $table = 'pengesahan';

    protected $fillable = [
        'dokumen_type',
        'dokumen_id',
        'versi',
        'kode_dokumen',
        'hash_isi',
        'status',
        'dicetak_at',
        'dicetak_oleh',
        'file_scan_path',
        'tanggal_pengesahan',
        'nama_pengesah',
        'jabatan_pengesah',
        'diunggah_oleh',
        'diunggah_at',
        'catatan',
    ];

    protected $casts = [
        'dokumen_id' => 'integer',
        'versi' => 'integer',
        'dicetak_at' => 'datetime',
        'dicetak_oleh' => 'integer',
        'tanggal_pengesahan' => 'date',
        'diunggah_oleh' => 'integer',
        'diunggah_at' => 'datetime',
    ];

    public function dokumen(): MorphTo
    {
        return $this->morphTo();
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
