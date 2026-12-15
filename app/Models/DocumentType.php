<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    protected $guarded = ['id', 'code'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'is_active' => 'boolean'];
    }

    /** Active document types that apply to a promoter or an agent. */
    public function scopeForRole(Builder $query, Role $role): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('applies_to', ['both', $role->value])
            ->orderBy('sort_order');
    }

    public function name(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_sw;
    }
}
