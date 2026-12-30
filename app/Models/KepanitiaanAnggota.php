<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KepanitiaanAnggota extends Model
{
    use HasFactory;

    protected $table = 'cbt_kepanitiaan_anggota';

    protected $fillable = [
        'kepanitiaan_id',
        'teacher_id',
        'nama',
        'nip_nuptk',
        'jabatan_kedinasan',
        'status_kepegawaian',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function kepanitiaan(): BelongsTo
    {
        return $this->belongsTo(Kepanitiaan::class, 'kepanitiaan_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
