<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'user_id',
        'title',
        'image_path',
        'content',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(\App\Models\NewsComment::class)->latest();
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'news_tag');
    }

    // Scope for published news
    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    // Everybody sees published news. The writer and the admin also see future news.
    public function scopeVisibleTo($query, ?User $user)
    {
        if ($user?->is_admin) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->published();

            if ($user) {
                $q->orWhere('user_id', $user->id);
            }
        });
    }

    public function isVisibleTo(?User $user): bool
    {
        return static::visibleTo($user)->whereKey($this->id)->exists();
    }
}
