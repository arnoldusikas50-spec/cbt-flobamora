<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'start_time',
        'end_time',
    ];

    public function studentAllocations(): HasMany
    {
        return $this->hasMany(StudentExamAllocation::class);
    }

    public function proctorAllocations(): HasMany
    {
        return $this->hasMany(ExamProctorAllocation::class);
    }

    /**
     * Rentang jam pelaksanaan ujian yang berlaku untuk semua jadwal:
     * jam mulai sesi terawal sampai jam selesai sesi terakhir.
     *
     * Form jadwal hanya mengumpulkan tanggal; bagian jam selalu diambil dari
     * sini (paritas "tanggal dari jadwal, jam dari sesi" pada effectiveWindow
     * alokasi pengawas). Bila belum ada sesi terkonfigurasi, fallback ke
     * hari penuh agar jadwal tidak pernah tertutup rapat.
     *
     * @return array{mulai: string, selesai: string} format 'H:i:s'
     */
    public static function rentangWaktu(): array
    {
        return [
            'mulai'   => static::query()->orderBy('start_time')->value('start_time') ?? '00:00:00',
            'selesai' => static::query()->orderByDesc('end_time')->value('end_time') ?? '23:59:59',
        ];
    }
}
