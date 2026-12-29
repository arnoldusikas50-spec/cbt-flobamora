<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionAudit extends Model
{
    use HasFactory;

    protected $table = 'question_audits';

    /** Tabel audit memakai kolom `waktu` (default CURRENT_TIMESTAMP), bukan created_at/updated_at. */
    public $timestamps = false;

    protected $fillable = [
        'question_id',
        'user_id',
        'aksi',
        'detail',
        'ip_address',
        'user_agent',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
