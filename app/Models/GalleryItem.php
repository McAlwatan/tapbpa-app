<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id');
    }

    public function imageUrl(): string
    {
        if (filled($this->image_path)) {
            if (str_starts_with($this->image_path, 'http') || str_starts_with($this->image_path, 'images/')) {
                return asset($this->image_path);
            }

            return asset('storage/'.$this->image_path);
        }

        return asset('images/hero-ring.jpg');
    }

    public function categoryLabel(bool $isEn = false): string
    {
        return match ($this->category) {
            'fights' => $isEn ? 'Fight Nights' : 'Mapambano',
            'weigh_ins' => $isEn ? 'Weigh-Ins' : 'Kupima Uzito',
            'events' => $isEn ? 'Events & Press' : 'Matukio na Mikutano',
            'leadership' => $isEn ? 'Leadership & BMT' : 'Uongozi na BMT',
            default => ucfirst((string) $this->category),
        };
    }
}
