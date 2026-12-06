<?php

namespace App\Models\Kurikulum;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot satu versi konten Tujuan Pembelajaran.
 *
 * `tujuan_pembelajaran_id` sengaja TANPA foreign key: riwayat harus tetap utuh
 * walau TP-nya dihapus (batch timpa = DELETE+CREATE, hapus massal, dsb) —
 * keputusan pada sketsa DDL RENCANA_FASE5_MODUL_TP.md §2.1.
 *
 * `snapshot` menampung seluruh atribut TP (kecuali id/timestamps) sebagai JSON
 * agar "pulihkan versi N" mereproduksi state persis — termasuk kolom di luar
 * daftar `bidangMateri` seperti alokasi ATP dan status persetujuan.
 */
class TujuanPembelajaranVersi extends Model
{
    protected $table = 'tujuan_pembelajaran_versi';

    protected $fillable = [
        'tujuan_pembelajaran_id',
        'versi',
        'snapshot',
        'hash',
        'user_id',
        'alasan',
        'arsip',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'arsip' => 'boolean',
        'versi' => 'integer',
    ];

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hash kanonik isi snapshot — dipakai dedup: dua snapshot dengan konten
     * identik tidak boleh menjadi dua versi berbeda.
     */
    public static function hashSnapshot(array $snapshot): string
    {
        ksort($snapshot);

        return hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
