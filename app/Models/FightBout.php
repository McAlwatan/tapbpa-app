<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FightBout extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rounds' => 'integer',
            'is_main_card' => 'boolean',
        ];
    }

    public function fightNight(): BelongsTo
    {
        return $this->belongsTo(FightNight::class);
    }
}
