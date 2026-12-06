<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtpVersi extends Model
{
    protected $table = 'atp_versi';

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'nama',
        'status',
        'fase',
        'tingkat',
        'total_jp',
        'alur',
        'user_id',
    ];

    protected $casts = [
        'teacher_id' => 'integer',
        'subject_id' => 'integer',
        'total_jp' => 'integer',
        'alur' => 'array',
        'user_id' => 'integer',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
