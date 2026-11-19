<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Komentar & balasan pengumuman (port dari tabel legacy CI4 `komentar` + `balasan`).
 * Balasan disimpan pada tabel yang sama dengan parent_id terisi.
 */
class AnnouncementComment extends Model
{
    use HasFactory;

    protected $table = 'announcement_comments';

    protected $fillable = [
        'announcement_id',
        'user_id',
        'parent_id',
        'body',
    ];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(AnnouncementLike::class, 'comment_id');
    }
}
