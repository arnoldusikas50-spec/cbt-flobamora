<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikPortofolio extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_portofolio';

    protected $fillable = [
        'hasil_id',
        'praktik_id',
        'siswa_id',
        'judul_item',
        'deskripsi_item',
        'tipe_item',
        'path_item',
        'thumbnail_path',
        'urutan',
        'is_highlight',
        'catatan_siswa',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_highlight' => 'boolean',
    ];

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(PraktikHasil::class, 'hasil_id');
    }

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'siswa_id');
    }
}
