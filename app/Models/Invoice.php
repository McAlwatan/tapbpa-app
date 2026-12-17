<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Invoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => InvoiceStatus::class,
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->latest();
    }

    /**
     * Issue a new invoice for a fee code, freezing the current TZS amount on the invoice row.
     * For registration fees, returns any existing non-cancelled registration invoice to stay idempotent.
     */
    public static function issueFor(User $user, string $feeCode, ?string $notes = null): ?self
    {
        $fee = FeeType::where('code', $feeCode)->where('is_active', true)->whereNotNull('amount')->first();
        if (! $fee) {
            return null;
        }

        if ($feeCode === 'registration') {
            $existing = static::where('user_id', $user->id)
                ->where('fee_type_id', $fee->id)
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($user, $fee, $notes): self {
            $year = now()->format('Y');
            $next = (static::whereYear('created_at', $year)->count()) + 1;
            $reference = sprintf('TAP-%s-%04d', $year, $next);
            while (static::where('reference', $reference)->exists()) {
                $next++;
                $reference = sprintf('TAP-%s-%04d', $year, $next);
            }

            $invoice = static::create([
                'reference' => $reference,
                'user_id' => $user->id,
                'fee_type_id' => $fee->id,
                'amount' => $fee->amount,
                'currency' => 'TZS',
                'status' => InvoiceStatus::Unpaid,
                'verify_token' => Str::random(40),
                'due_at' => now()->addDays(14),
                'notes' => $notes,
            ]);

            Audit::record('invoice_issued', $reference . ' (' . number_format($fee->amount) . ' TZS)', $invoice, [
                'reference' => $reference,
                'fee_code' => $fee->code,
                'amount' => $fee->amount,
            ], auth()->user() ?? $user);

            return $invoice;
        });
    }

    /**
     * Mark this invoice as Paid (via ClickPesa auto-verify or Mweka Hazina confirmation).
     * Generates a unique numbered receipt and activates the member if this is their registration fee.
     */
    public function markPaid(PaymentSubmission $payment, ?User $actor = null): self
    {
        return DB::transaction(function () use ($payment, $actor): self {
            /** @var self $locked */
            $locked = static::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === InvoiceStatus::Paid) {
                return $locked;
            }

            $year = now()->format('Y');
            $next = static::whereNotNull('receipt_number')->whereYear('paid_at', $year)->count() + 1;
            $receipt = sprintf('RCP-%s-%04d', $year, $next);
            while (static::where('receipt_number', $receipt)->exists()) {
                $next++;
                $receipt = sprintf('RCP-%s-%04d', $year, $next);
            }

            $payment->forceFill([
                'status' => 'confirmed',
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $locked->forceFill([
                'status' => InvoiceStatus::Paid,
                'receipt_number' => $receipt,
                'paid_at' => now(),
            ])->save();

            $locked->loadMissing(['feeType', 'user']);

            if ($locked->feeType?->code === 'registration') {
                $profile = MemberProfile::forUser($locked->user);
                if ($profile->status !== MemberStatus::Active) {
                    $profile->forceFill(['status' => MemberStatus::Active])->save();
                }
            }

            Audit::record('payment_confirmed', $receipt . ' · ' . $locked->reference, $locked, [
                'reference' => $locked->reference,
                'receipt_number' => $receipt,
                'channel' => $payment->channel,
                'provider_reference' => $payment->provider_reference,
                'amount' => $payment->amount,
            ], $actor);

            return $locked->fresh();
        });
    }
}
