<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Donation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_anonymous' => 'boolean',
            'show_amount_publicly' => 'boolean',
            'is_visible_public' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $d) {
            if (blank($d->reference)) {
                $year = now()->format('Y');
                $next = static::whereYear('created_at', $year)->count() + 1;
                $ref = sprintf('DON-%s-%04d', $year, $next);
                while (static::where('reference', $ref)->exists()) {
                    $ref = sprintf('DON-%s-%04d', $year, ++$next);
                }
                $d->reference = $ref;
            }
            if (blank($d->tracking_token)) {
                $d->tracking_token = Str::random(40);
            }
        });
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function confirm(User $by): void
    {
        $year = now()->format('Y');
        $next = static::whereNotNull('receipt_number')->whereYear('confirmed_at', $year)->count() + 1;
        $receipt = sprintf('DRCP-%s-%04d', $year, $next);
        while (static::where('receipt_number', $receipt)->exists()) {
            $receipt = sprintf('DRCP-%s-%04d', $year, ++$next);
        }

        $this->update([
            'status' => 'confirmed',
            'confirmed_by' => $by->id,
            'confirmed_at' => now(),
            'rejection_reason' => null,
            'receipt_number' => $receipt,
        ]);

        Audit::record('donation_confirmed', $receipt . ' · ' . $this->reference, $this, [
            'amount' => $this->amount,
        ], $by);
    }

    public function reject(User $by, string $reason): void
    {
        $this->update([
            'status' => 'rejected',
            'confirmed_by' => $by->id,
            'confirmed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        Audit::record('donation_rejected', $this->reference, $this, [
            'reason' => $reason,
        ], $by);
    }
}
