<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamProctorAction extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'exam_attempt_id',
        'proctor_user_id',
        'action_type',
        'reason',
        'parameters',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'created_at' => 'datetime',
    ];

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function proctorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proctor_user_id');
    }
}
