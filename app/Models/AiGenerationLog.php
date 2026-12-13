<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris per pemanggilan AI yang menghasilkan konten (TP, KKTP, soal).
 * Menyimpan prompt + respons mentah supaya hasil generate bisa diaudit ulang.
 */
class AiGenerationLog extends Model
{
    protected $table = 'ai_generation_logs';

    protected $fillable = [
        'user_id',
        'fitur',
        'prompt',
        'system_instruction',
        'response',
        'model',
        'prompt_tokens',
        'output_tokens',
        'total_tokens',
        'status',
        'item_count',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'prompt_tokens' => 'integer',
        'output_tokens' => 'integer',
        'total_tokens' => 'integer',
        'item_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
