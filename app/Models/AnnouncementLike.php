<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Like pengumuman / komentar (port dari tabel legacy CI4 `post_likes`).
 * `comment_id` NULL berarti like diberikan pada pengumuman, bukan komentar.
 */
class AnnouncementLike extends Model
{
    use HasFactory;

    protected $table = 'announcement_likes';

    protected $fillable = [
        'announcement_id',
        'comment_id',
        'user_id',
    ];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(AnnouncementComment::class, 'comment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
