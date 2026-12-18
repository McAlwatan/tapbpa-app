<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** PUB-01 / PUB-03 / PUB-04: Leaders, Past Leaders, Walezi (Patrons), and Advisory Board. */
class PublicProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function roleTitle(bool $isEn = false): string
    {
        return $isEn ? $this->role_en : $this->role_sw;
    }

    public function bioText(bool $isEn = false): ?string
    {
        return $isEn ? ($this->bio_en ?: $this->bio_sw) : ($this->bio_sw ?: $this->bio_en);
    }

    public function photoUrl(): ?string
    {
        if (blank($this->photo_path)) {
            return null;
        }
        if (str_starts_with($this->photo_path, 'http') || str_starts_with($this->photo_path, 'images/')) {
            return asset($this->photo_path);
        }

        return asset('storage/'.$this->photo_path);
    }

    public static function groupLabel(string $group, bool $isEn = false): string
    {
        return match ($group) {
            'current_leader' => $isEn ? 'Current Leadership' : 'Uongozi wa Sasa',
            'past_leader' => $isEn ? 'Past Chairpersons & Secretaries' : 'Viongozi Waliopita',
            'patron_local' => $isEn ? 'Local Patrons (Walezi)' : 'Walezi wa Ndani',
            'patron_international' => $isEn ? 'International Patrons' : 'Walezi wa Kimataifa',
            'advisory_board' => $isEn ? 'Advisory Board (Baraza la Ushauri)' : 'Baraza la Ushauri',
            default => ucfirst($group),
        };
    }
}
