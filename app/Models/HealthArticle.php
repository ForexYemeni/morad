<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HealthArticle extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (HealthArticle $article): void {
            if (blank($article->slug)) {
                $article->slug = Str::slug($article->title) ?: 'article-'.uniqid();
            }
        });

        static::saving(function (HealthArticle $article): void {
            if ($article->status === 'published' && blank($article->published_at)) {
                $article->published_at = now();
            }
        });
    }

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'category',
        'type',
        'read_minutes',
        'cover',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'read_minutes' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }
}
