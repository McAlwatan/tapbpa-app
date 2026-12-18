<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $event) {
            if (blank($event->slug)) {
                $base = Str::slug($event->title);
                $slug = $base ?: 'event';
                $counter = 1;
                while (static::where('slug', $slug)->where('id', '!=', $event->id)->exists()) {
                    $slug = $base.'-'.(++$counter);
                }
                $event->slug = $slug;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'upcoming')->orderBy('event_date', 'asc');
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('status', 'completed')->orderByDesc('event_date');
    }

    public function posterUrl(): string
    {
        if (filled($this->poster_path)) {
            if (str_starts_with($this->poster_path, 'http') || str_starts_with($this->poster_path, 'images/')) {
                return asset($this->poster_path);
            }

            return asset('storage/'.$this->poster_path);
        }

        return asset('images/hero-ring.jpg');
    }

    public function statusLabel(bool $isEn = false): string
    {
        return match ($this->status) {
            'upcoming' => $isEn ? 'Upcoming' : 'Linalokuja',
            'completed' => $isEn ? 'Completed' : 'Limekamilika',
            'cancelled' => $isEn ? 'Cancelled' : 'Limeahirishwa',
            default => ucfirst((string) $this->status),
        };
    }
}
