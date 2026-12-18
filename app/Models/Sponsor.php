<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Sponsor extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'show_amount_publicly' => 'boolean',
            'sort_order' => 'integer',
            'confirmed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $s) {
            if (blank($s->reference)) {
                $year = now()->format('Y');
                $next = static::whereYear('created_at', $year)->count() + 1;
                $ref = sprintf('SPO-%s-%04d', $year, $next);
                while (static::where('reference', $ref)->exists()) {
                    $ref = sprintf('SPO-%s-%04d', $year, ++$next);
                }
                $s->reference = $ref;
            }
            if (blank($s->tracking_token)) {
                $s->tracking_token = Str::random(40);
            }
        });
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function logoUrl(): ?string
    {
        if (blank($this->logo_path)) {
            return null;
        }
        if (str_starts_with($this->logo_path, 'http') || str_starts_with($this->logo_path, 'images/')) {
            return asset($this->logo_path);
        }

        return asset('storage/'.$this->logo_path);
    }

    public function confirmPayment(User $by): void
    {
        $this->update([
            'payment_status' => 'confirmed',
            'confirmed_by' => $by->id,
            'confirmed_at' => now(),
        ]);

        Audit::record('sponsor_payment_confirmed', $this->organization_name, $this, [
            'reference' => $this->reference,
            'amount' => $this->amount,
        ], $by);
    }

    public function approveForPublic(User $by): void
    {
        $this->update([
            'approval_status' => 'approved',
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);

        Audit::record('sponsor_approved', $this->organization_name, $this, [
            'reference' => $this->reference,
        ], $by);
    }
}
