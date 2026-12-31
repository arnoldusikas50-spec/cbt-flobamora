<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KepanitiaanPengawas extends Model
{
    use HasFactory;

    protected $table = 'cbt_kepanitiaan_pengawas';

    protected $fillable = [
        'kepanitiaan_id',
        'teacher_id',
        'user_id',
        'nama',
        'nip_nuptk',
        'keterangan',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
