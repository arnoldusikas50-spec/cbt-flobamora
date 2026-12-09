<?php

namespace App\Models\Kurikulum;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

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

    public function jumlahTp(): int
    {
        $units = (array) ($this->materi_units ?? []);

        $ids = collect($units)
            ->flatMap(fn ($unit) => (array) ($unit['tp_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique();

        if ($ids->isNotEmpty()) {
            return $ids->count();
        }

        // Dokumen lama/AI kadang hanya menyimpan daftar_tp tanpa tp_ids.
        return collect($units)
            ->flatMap(fn ($unit) => (array) ($unit['daftar_tp'] ?? []))
            ->map(fn ($tp) => trim((string) ($tp['kode'] ?? '')))
            ->filter()
            ->unique()
            ->count();
    }

    /** Alasan teknis disimpan apa adanya; label ini yang dibaca pengguna. */
    public function alasanLabel(): string
    {
        return match ((string) $this->alasan) {
            'sebelum_regenerate' => 'Disusun ulang',
            'sebelum_pulihkan' => 'Sebelum dipulihkan',
            '' => 'Versi tersimpan',
            default => Str::headline((string) $this->alasan),
        };
    }
}
