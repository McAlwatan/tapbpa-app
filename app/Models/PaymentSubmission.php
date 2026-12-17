<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class PaymentSubmission extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_date' => 'date',
            'reviewed_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function hasAmountMismatch(): bool
    {
        return $this->invoice && $this->amount !== $this->invoice->amount;
    }

    /** Mweka Hazina rejects a manual payment slip with a reason; invoice returns to Rejected so member can retry. */
    public function reject(User $treasurer, string $reason): void
    {
        abort_unless($treasurer->role->canVerifyPayments(), 403);
        abort_if($this->user_id === $treasurer->id, 403);

        DB::transaction(function () use ($treasurer, $reason): void {
            $clean = trim($reason);

            $this->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $treasurer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $clean,
            ])->save();

            $invoice = $this->invoice()->lockForUpdate()->first();
            if ($invoice && $invoice->status !== InvoiceStatus::Paid) {
                $invoice->forceFill(['status' => InvoiceStatus::Rejected])->save();

                if ($invoice->feeType?->code === 'registration') {
                    $profile = MemberProfile::forUser($invoice->user);
                    if ($profile->status === MemberStatus::PaymentPending) {
                        $profile->forceFill([
                            'status' => MemberStatus::Approved,
                            'review_note' => $clean,
                        ])->save();
                    }
                }
            }

            Audit::record('payment_rejected', $clean, $this, [
                'invoice_reference' => $invoice?->reference,
                'provider_reference' => $this->provider_reference,
                'reason' => $clean,
            ], $treasurer);
        });
    }
}
