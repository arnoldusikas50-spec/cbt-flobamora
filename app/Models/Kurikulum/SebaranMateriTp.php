<?php

namespace App\Models\Kurikulum;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tautan satu unit pada dokumen Sebaran Materi ke baris Tujuan Pembelajaran.
 *
 * `tujuan_pembelajaran_id` boleh NULL: TP sumber sudah dihapus atau berada di
 * luar scope (semester/tingkat/status). Snapshot `kode_snapshot` dan
 * `deskripsi_snapshot` tetap disimpan supaya dokumen lama dapat ditelusuri.
 */
class SebaranMateriTp extends Model
{
    protected $table = 'sebaran_materi_tp';

    protected $fillable = [
        'sebaran_id',
        'unit_index',
        'tujuan_pembelajaran_id',
        'kode_snapshot',
        'deskripsi_snapshot',
    ];

    protected $casts = [
        'sebaran_id' => 'integer',
        'unit_index' => 'integer',
        'tujuan_pembelajaran_id' => 'integer',
    ];

    public function sebaran(): BelongsTo
    {
        return $this->belongsTo(SebaranMateri::class, 'sebaran_id');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }
}
