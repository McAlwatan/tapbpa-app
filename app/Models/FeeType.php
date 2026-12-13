<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    protected $guarded = ['id', 'code', 'unit', 'payer', 'beneficiary'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Every change to a fee is written to the activity log: who, what, old and new value.
        static::updated(function (FeeType $fee) {
            if ($fee->wasChanged(['amount', 'is_active'])) {
                Audit::record('fee_changed', $fee->code, $fee, [
                    'code' => $fee->code,
                    'amount' => ['old' => $fee->getOriginal('amount'), 'new' => $fee->amount],
                    'is_active' => ['old' => (bool) $fee->getOriginal('is_active'), 'new' => $fee->is_active],
                ]);
            }
        });
    }

    /** Current amount in TZS for a fee code, or null if it has not been decided yet. */
    public static function amountFor(string $code): ?int
    {
        return static::where('code', $code)->where('is_active', true)->value('amount');
    }

    public function name(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_sw;
    }
}
