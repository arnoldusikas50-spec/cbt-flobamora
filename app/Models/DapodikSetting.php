<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DapodikSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'server_url',
        'npsn',
        'secret_token',
        'semester_id',
        'auto_sync',
        'is_active',
        'last_sync_at',
    ];

    protected $casts = [
        'auto_sync' => 'boolean',
        'is_active' => 'boolean',
        'last_sync_at' => 'datetime',
    ];

    public static function instance(): self
    {
        return static::firstOrCreate([], [
            'server_url' => 'http://localhost:5774',
            'semester_id' => '20251',
            'auto_sync' => false,
            'is_active' => false,
        ]);
    }
}
