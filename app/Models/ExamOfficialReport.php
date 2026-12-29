<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arsip laporan pelaksanaan ujian — port tabel `cbt_laporan` CI4 (Laporan.php).
 *
 * Menampung Berita Acara per ruang+sesi, Pakta Integritas, Daftar Hadir, lampiran
 * dokumen lain, dan isian formulir ( kolom `content`).
 */
class ExamOfficialReport extends Model
{
    use HasFactory;

    public const TYPE_BERITA_ACARA = 'Berita Acara';

    public const TYPE_PAKTA_INTEGRITAS = 'Pakta Integritas';

    public const TYPE_DAFTAR_HADIR = 'Daftar Hadir Peserta';

    public const TYPE_LAPORAN_PELAKSANAAN = 'Laporan Pelaksanaan';

    public const TYPE_LAINNYA = 'Lain-Lain';

    public const STATUS_CHECKING = 0;

    public const STATUS_APPROVED = 1;

    public const STATUS_CORRECTION = 2;

    public const TYPES = [
        self::TYPE_BERITA_ACARA,
        self::TYPE_PAKTA_INTEGRITAS,
        self::TYPE_DAFTAR_HADIR,
        self::TYPE_LAPORAN_PELAKSANAAN,
        self::TYPE_LAINNYA,
    ];

    protected $fillable = [
        'exam_schedule_id',
        'exam_room_id',
        'exam_session_id',
        'user_id',
        'document_type',
        'title',
        'description',
        'proctor_name',
        'supervisor_nip',
        'present_count',
        'absent_count',
        'expected_count',
        'notes',
        'attachment_path',
        'photo_1',
        'photo_2',
        'photo_3',
        'content',
        'status',
        'exam_date',
        'dedup_key',
        'approved_by',
        'approved_at',
        'correction_reason',
        'reported_at',
    ];

    protected $casts = [
        'content' => 'array',
        'status' => 'integer',
        'exam_date' => 'date',
        'reported_at' => 'datetime',
        'approved_at' => 'datetime',
        'present_count' => 'integer',
        'absent_count' => 'integer',
        'expected_count' => 'integer',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function examRoom(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class);
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function photos(): array
    {
        return array_values(array_filter([$this->photo_1, $this->photo_2, $this->photo_3]));
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Admin dan panitia inti melihat seluruh arsip; peran lain hanya miliknya sendiri.
     */
    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id || $user->hasRole(['admin', 'panitia']);
    }

    /**
     * Dokumen yang sudah disetujui hanya boleh diubah oleh admin (CI4 L:945-954).
     */
    public function isEditableBy(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($this->isApproved()) {
            return false;
        }

        return $this->user_id === $user->id || $user->hasRole('panitia');
    }

    /**
     * Menyusul celah CI4 L:1135 yang mengizinkan panitia menghapus dokumen terapprove.
     */
    public function isDeletableBy(User $user): bool
    {
        return $this->isEditableBy($user);
    }

    /**
     * Hak verifikasi: admin atau panitia inti, bukan pengawas ruang (CI4 L:1281-1297).
     */
    public static function canApprove(User $user): bool
    {
        return $user->hasRole(['admin', 'panitia']);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(['admin', 'panitia'])) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }
}
