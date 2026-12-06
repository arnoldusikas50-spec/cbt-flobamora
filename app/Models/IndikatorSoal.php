<?php

namespace App\Models;

use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Indikator soal sebagai entitas (fase 6, expand).
 *
 * Satu baris per rumusan unik per TP — dedup ditegakkan unique index
 * `(tujuan_pembelajaran_id, rumusan)`. `rumusan` dibatasi 500 karakter agar
 * bisa masuk index (data existing maks 191).
 *
 * `disetujui` belum punya workflow — semua baris backfill/guru bernilai
 * false; kontrak approval indikator adalah fase tersendiri.
 */
class IndikatorSoal extends Model
{
    protected $table = 'indikator_soal';

    protected $fillable = [
        'tujuan_pembelajaran_id',
        'rumusan',
        'level_kognitif',
        'bentuk_disarankan',
        'asal',
        'disetujui',
    ];

    protected $casts = [
        'disetujui' => 'boolean',
        'tujuan_pembelajaran_id' => 'integer',
    ];

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id');
    }

    /**
     * Cari atau buat entitas untuk rumusan teks item. Null bila rumusan
     * kosong atau tujuan bukan TP (rujukan master CP tidak punya entitas).
     */
    public static function untukItem(?int $tujuanPembelajaranId, ?string $rumusan, array $atribut = []): ?self
    {
        $rumusan = trim((string) $rumusan);

        if ($rumusan === '' || $tujuanPembelajaranId === null) {
            return null;
        }

        // Hanya TP fisik yang boleh memiliki indikator — id yang resolve ke
        // master CP (peran 'cp' di view) sengaja tidak membuat entitas.
        if (! TujuanPembelajaran::query()->tp()->whereKey($tujuanPembelajaranId)->exists()) {
            return null;
        }

        return static::query()->firstOrCreate(
            ['tujuan_pembelajaran_id' => $tujuanPembelajaranId, 'rumusan' => mb_substr($rumusan, 0, 500)],
            $atribut + ['asal' => $atribut['asal'] ?? 'guru']
        );
    }
}
