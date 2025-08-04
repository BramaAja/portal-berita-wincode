<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class News extends Model
{
    use HasFactory;

    protected $fillable = [
        'subcategory_id',
        'title',
        'slug',
        'description',
        'content',
        'featured_image',
    ];

    public function subcategory()
    {
        return $this->belongsTo(NewsSubcategory::class);
    }

    public function getFeaturedImageUrlAttribute()
    {
        return $this->featured_image
            ? Storage::disk('public')->url($this->featured_image)
            : null;
    }

    public function getRouteKeyName()
    {
        return 'id';
    }

    /**
    * Get all users who saved this news
    */
    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'user_saved_news', 'news_id', 'user_id')
                    ->withTimestamps()
                    ->orderBy('user_saved_news.created_at', 'desc');
    }

    /**
    * Get count of users who saved this news
    */
    public function savedCount(): int
    {
        return $this->savedByUsers()->count();
    }

    /**
    * Check if news is saved by specific user
    */
    public function isSavedByUser($userId): bool
    {
        return $this->savedByUsers()->where('user_id', $userId)->exists();
    }
}
