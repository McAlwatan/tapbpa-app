<?php

namespace App\Models;

use App\Support\Audit;
use App\Support\MemberGate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/** M10 (BOX-02..BOX-05): International trip abroad for a boxer managed by an Agent. */
class BoxerTrip extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'fight_date' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function boxer(): BelongsTo
    {
        return $this->belongsTo(Boxer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * BOX-03: Charge the boxer travelling abroad fee if TAPBPA has configured it;
     * otherwise issue the trip confirmation directly so agents are not blocked.
     */
    public function requestClearance(): ?Invoice
    {
        $this->loadMissing(['agent', 'boxer']);

        if (MemberGate::isRestricted($this->agent)) {
            throw new RuntimeException('Annual fees are overdue. Please pay your annual invoice before registering boxer trips.');
        }

        if ($this->invoice_id) {
            return $this->invoice;
        }

        $feeAmount = FeeType::amountFor('boxer_abroad');

        if ($feeAmount && $feeAmount > 0) {
            $invoice = Invoice::issueMultiLine($this->agent, [
                [
                    'fee_code' => 'boxer_abroad',
                    'description' => "Boxer Travel Clearance: {$this->boxer->full_name} ({$this->destination_country})",
                    'quantity' => 1,
                    'unit_amount' => $feeAmount,
                    'receiver' => 'tapbpa',
                ],
            ], "Boxer Trip Abroad: {$this->boxer->full_name} -> {$this->destination_country}");

            $invoice->forceFill(['invoice_type' => 'boxer_trip'])->save();

            $this->forceFill([
                'invoice_id' => $invoice->id,
                'status' => 'invoiced',
            ])->save();

            return $invoice;
        }

        $this->issueConfirmation($this->agent);

        return null;
    }

    /** BOX-04: Generate unique TRP-YYYY-XXXX confirmation number once paid (or when fee is zero). */
    public function issueConfirmation(?User $actor = null): self
    {
        if (filled($this->confirmation_number)) {
            return $this;
        }

        $year = now()->format('Y');
        $next = static::whereNotNull('confirmation_number')->whereYear('confirmed_at', $year)->count() + 1;
        $code = sprintf('TRP-%s-%04d', $year, $next);
        while (static::where('confirmation_number', $code)->exists()) {
            $code = sprintf('TRP-%s-%04d', $year, ++$next);
        }

        $this->forceFill([
            'status' => 'confirmed',
            'confirmation_number' => $code,
            'confirmed_at' => now(),
        ])->save();

        Audit::record('boxer_trip_confirmed', $code . ' · ' . ($this->boxer?->full_name ?? ''), $this, [
            'destination' => $this->destination_country,
            'invoice_id' => $this->invoice_id,
        ], $actor);

        return $this;
    }
}
