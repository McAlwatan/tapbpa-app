<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id', 'key', 'type'];

    protected static function booted(): void
    {
        static::updated(function (Setting $setting) {
            if ($setting->wasChanged('value')) {
                Audit::record('setting_changed', $setting->key, $setting, [
                    'key' => $setting->key,
                    'old' => $setting->getOriginal('value'),
                    'new' => $setting->value,
                ]);
            }
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public function label(): string
    {
        return app()->getLocale() === 'en' ? $this->label_en : $this->label_sw;
    }

    public function help(): ?string
    {
        return app()->getLocale() === 'en' ? $this->help_en : $this->help_sw;
    }
}
