<?php

namespace App\Models\Kurikulum;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Referensi terverifikasi untuk daftar pustaka modul ajar (mencegah sitasi fiktif AI).
 */
class Referensi extends Model
{
    protected $table = 'referensi';

    protected $fillable = [
        'subject_id',
        'jenis',
        'sitasi',
        'diverifikasi',
    ];

    protected $casts = [
        'subject_id' => 'integer',
        'diverifikasi' => 'boolean',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
