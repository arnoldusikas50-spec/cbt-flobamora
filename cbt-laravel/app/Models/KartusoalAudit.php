<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KartusoalAudit extends Model
{
    use HasFactory;

    protected $table = 'cbt_kartu_soal_audit';

    public $timestamps = false;

    protected $fillable = [
        'kartu_soal_id',
        'user_id',
        'aksi',
        'detail',
        'ip_address',
        'user_agent',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function kartuSoal(): BelongsTo
    {
        return $this->belongsTo(Kartusoal::class, 'kartu_soal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
