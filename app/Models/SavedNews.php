<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedNews extends Model
{
    use HasFactory;

    protected $table = 'user_saved_news';

    protected $fillable = [
        'user_id',
        'news_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that saved the news
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the news that was saved
     */
    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    /**
     * Scope untuk filter berdasarkan user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope untuk filter berdasarkan news
     */
    public function scopeForNews($query, $newsId)
    {
        return $query->where('news_id', $newsId);
    }

    /**
     * Check apakah user sudah save news tertentu
     */
    public static function isSaved($userId, $newsId): bool
    {
        return self::where('user_id', $userId)
                   ->where('news_id', $newsId)
                   ->exists();
    }

    /**
     * Toggle save status untuk user dan news
     */
    public static function toggle($userId, $newsId): bool
    {
        $savedNews = self::where('user_id', $userId)
                         ->where('news_id', $newsId)
                         ->first();

        if ($savedNews) {
            $savedNews->delete();
            return false;
        } else {
            self::create([
                'user_id' => $userId,
                'news_id' => $newsId,
            ]);
            return true;
        }
    }
}
