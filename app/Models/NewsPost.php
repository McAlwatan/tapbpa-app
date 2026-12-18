<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NewsPost extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $post) {
            if (blank($post->slug)) {
                $base = Str::slug($post->title);
                $slug = $base ?: 'news';
                $counter = 1;
                while (static::where('slug', $slug)->where('id', '!=', $post->id)->exists()) {
                    $slug = $base.'-'.(++$counter);
                }
                $post->slug = $slug;
            }

            if ($post->is_published && blank($post->published_at)) {
                $post->published_at = now();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderByDesc('published_at')->orderByDesc('id');
    }

    public function coverUrl(): string
    {
        if (filled($this->cover_image)) {
            if (str_starts_with($this->cover_image, 'http') || str_starts_with($this->cover_image, 'images/')) {
                return asset($this->cover_image);
            }

            return asset('storage/'.$this->cover_image);
        }

        return asset('images/hero-ring.jpg');
    }

    public function categoryLabel(bool $isEn = false): string
    {
        return match ($this->category) {
            'announcement' => $isEn ? 'Announcement' : 'Tangazo Rasmi',
            'fight_news' => $isEn ? 'Fight News' : 'Habari za Mapambano',
            'bmt_update' => $isEn ? 'BMT Update' : 'Taarifa za BMT',
            'press_release' => $isEn ? 'Press Release' : 'Taarifa kwa Umma',
            default => ucfirst((string) $this->category),
        };
    }
}
