<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapaianPembelajaranAudit extends Model
{
    protected $table = 'capaian_pembelajaran_audit';

    public $timestamps = false;

    protected $fillable = [
        'capaian_pembelajaran_id',
        'user_id',
        'aksi',
        'perubahan',
        'ip_address',
        'user_agent',
        'waktu',
    ];

    protected $casts = [
        'capaian_pembelajaran_id' => 'integer',
        'user_id' => 'integer',
        'perubahan' => 'array',
        'waktu' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
