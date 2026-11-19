<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikFile extends Model
{
    use HasFactory;

    protected $table = 'cbt_praktik_file';

    protected $fillable = [
        'hasil_id',
        'praktik_id',
        'siswa_id',
        'nama_file',
        'nama_file_asli',
        'tipe_file',
        'ukuran_file',
        'path_file',
        'keterangan',
    ];

    protected $casts = [
        'ukuran_file' => 'integer',
    ];

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(PraktikHasil::class, 'hasil_id');
    }

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'siswa_id');
    }
}
