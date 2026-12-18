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

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->latest();
    }

    /**
     * INV-04: Return total breakdown grouped by receiver (tapbpa, bmt, boxers_association).
     * Falls back cleanly to feeType->beneficiary for any legacy single-line invoice.
     *
     * @return array<string, int>
     */
    public function receiverBreakdown(): array
    {
        $lines = $this->relationLoaded('lines') ? $this->lines : $this->lines()->get();

        if ($lines->isEmpty()) {
            $receiver = $this->feeType?->beneficiary ?: 'tapbpa';

            return [$receiver => (int) $this->amount];
        }

        $totals = [];
        foreach ($lines as $line) {
            $key = $line->receiver ?: 'tapbpa';
            $totals[$key] = ($totals[$key] ?? 0) + (int) $line->line_total;
        }

        return $totals;
    }

    private static function nextReference(): string
    {
        $year = now()->format('Y');
        $next = (static::whereYear('created_at', $year)->count()) + 1;
        $reference = sprintf('TAP-%s-%04d', $year, $next);
        while (static::where('reference', $reference)->exists()) {
            $next++;
            $reference = sprintf('TAP-%s-%04d', $year, $next);
        }

        return $reference;
    }

    /**
     * Issue a new single-fee invoice, freezing the current TZS amount on both the invoice and its line item.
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
            $reference = static::nextReference();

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

            $invoice->lines()->create([
                'fee_type_id' => $fee->id,
                'fee_code' => $fee->code,
                'description' => $fee->name_en ?: $fee->name_sw,
                'quantity' => 1,
                'unit_amount' => $fee->amount,
                'line_total' => $fee->amount,
                'receiver' => $fee->beneficiary ?: 'tapbpa',
            ]);

            Audit::record('invoice_issued', $reference . ' (' . number_format($fee->amount) . ' TZS)', $invoice, [
                'reference' => $reference,
                'fee_code' => $fee->code,
                'amount' => $fee->amount,
            ], auth()->user() ?? $user);

            return $invoice->load('lines');
        });
    }

    /**
     * INV-03 / INV-08: Issue a multi-line invoice combining multiple fees across receivers (TAPBPA, BMT, Boxers' Association).
     *
     * @param  array<int, array{fee_code?: string, fee_type_id?: int|null, description?: string, quantity?: int, unit_amount?: int, receiver?: string}>  $items
     */
    public static function issueMultiLine(User $user, array $items, ?string $notes = null, ?\DateTimeInterface $dueAt = null): self
    {
        return DB::transaction(function () use ($user, $items, $notes, $dueAt): self {
            $prepared = [];
            $grandTotal = 0;
            $primaryFeeId = null;

            foreach ($items as $item) {
                $fee = null;
                if (! empty($item['fee_code'])) {
                    $fee = FeeType::where('code', $item['fee_code'])->first();
                } elseif (! empty($item['fee_type_id'])) {
                    $fee = FeeType::find($item['fee_type_id']);
                }

                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unit = (int) ($item['unit_amount'] ?? $fee?->amount ?? 0);
                $lineTotal = $qty * $unit;
                $receiver = $item['receiver'] ?? $fee?->beneficiary ?? 'tapbpa';
                $desc = $item['description'] ?? ($fee ? ($fee->name_en ?: $fee->name_sw) : 'Fee');

                if ($primaryFeeId === null && $fee) {
                    $primaryFeeId = $fee->id;
                }

                $prepared[] = [
                    'fee_type_id' => $fee?->id,
                    'fee_code' => $item['fee_code'] ?? $fee?->code,
                    'description' => $desc,
                    'quantity' => $qty,
                    'unit_amount' => $unit,
                    'line_total' => $lineTotal,
                    'receiver' => $receiver,
                ];
                $grandTotal += $lineTotal;
            }

            $reference = static::nextReference();

            $invoice = static::create([
                'reference' => $reference,
                'user_id' => $user->id,
                'fee_type_id' => $primaryFeeId,
                'amount' => $grandTotal,
                'currency' => 'TZS',
                'status' => InvoiceStatus::Unpaid,
                'verify_token' => Str::random(40),
                'due_at' => $dueAt ?? now()->addDays(14),
                'notes' => $notes,
            ]);

            foreach ($prepared as $line) {
                $invoice->lines()->create($line);
            }

            Audit::record('invoice_issued', $reference . ' (' . number_format($grandTotal) . ' TZS, ' . count($prepared) . ' lines)', $invoice, [
                'reference' => $reference,
                'amount' => $grandTotal,
                'lines_count' => count($prepared),
                'breakdown' => $invoice->receiverBreakdown(),
            ], auth()->user() ?? $user);

            return $invoice->load('lines');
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

            // FGT-12: Auto-issue fight permit once a fight night invoice is confirmed paid.
            if ($locked->invoice_type === 'fight_night') {
                $fightNight = FightNight::where('invoice_id', $locked->id)->first();
                $fightNight?->issuePermit($actor);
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
