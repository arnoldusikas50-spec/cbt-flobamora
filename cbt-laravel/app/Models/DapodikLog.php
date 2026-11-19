<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DapodikLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity',
        'method',
        'status',
        'processed_count',
        'added_count',
        'updated_count',
        'note',
        'user_id',
    ];

    protected $casts = [
        'processed_count' => 'integer',
        'added_count' => 'integer',
        'updated_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
