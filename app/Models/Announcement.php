<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengumuman / informasi sekolah (port dari tabel legacy CI4 `post`).
 *
 * Kolom `audience` menyimpan tujuan pengumuman dalam bentuk JSON array,
 * berisi 'guru', 'siswa', dan/atau id rombel (lihat migrasi).
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'body',
        'audience',
    ];

    protected $casts = [
        'audience' => 'array',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AnnouncementComment::class, 'announcement_id');
    }

    /** Komentar tingkat atas (balasan punya parent_id terisi). */
    public function rootComments(): HasMany
    {
        return $this->comments()->whereNull('parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(AnnouncementLike::class, 'announcement_id');
    }

    /**
     * Apakah pengumuman ini ditujukan kepada user tertentu?
     *
     * Admin selalu boleh melihat seluruh pengumuman (mode kelola).
     * Selain itu: tanpa audience = untuk semua orang, atau audience
     * menyebut peran user / rombel user tersebut.
     */
    public function isAudienceOf(User $user): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        $audience = $this->audience ?? [];
        if (empty($audience)) {
            return true;
        }

        if (in_array($user->role, $audience, true)) {
            return true;
        }

        // Audience berupa id rombel → cocokkan dengan rombel siswa.
        if ($user->isStudent() && $user->student?->classroom_id) {
            return in_array((string) $user->student->classroom_id, array_map('strval', $audience), true);
        }

        return false;
    }

    /** Label audience untuk ditampilkan di UI. */
    public function audienceLabels(): array
    {
        $labels = [];
        foreach ($this->audience ?? [] as $item) {
            if ($item === 'guru') {
                $labels[] = 'Semua Guru';
            } elseif ($item === 'siswa') {
                $labels[] = 'Semua Siswa';
            } elseif (ctype_digit((string) $item)) {
                $labels[] = Classroom::withTrashed()->find((int) $item)?->name ?? ('Rombel #' . $item);
            } else {
                $labels[] = (string) $item;
            }
        }

        return $labels;
    }
}
