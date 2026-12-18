<?php

namespace App\Models;

use App\Support\Audit;
use App\Support\MemberGate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/** M9 (FGT-01..FGT-16): A Fight Night organised by a Promoter under an approved Promotion Organisation. */
class FightNight extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'permit_issued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(PromotionOrganisation::class, 'promotion_organisation_id');
    }

    public function bouts(): HasMany
    {
        return $this->hasMany(FightBout::class)->orderByDesc('is_main_card')->orderBy('id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * FGT-08..FGT-11: Build one multi-line invoice combining all BUTI charges split by receiver (TAPBPA, Boxers' Association, BMT).
     */
    public function generateInvoice(): Invoice
    {
        if ($this->invoice_id) {
            return $this->invoice;
        }

        $this->loadMissing(['user', 'organisation', 'bouts']);

        if (! $this->organisation || $this->organisation->status !== 'approved') {
            throw new RuntimeException('Promotion organisation must be approved before invoicing a fight night (ORG-06).');
        }

        if (MemberGate::isRestricted($this->user)) {
            throw new RuntimeException('Annual fees are overdue. Please pay your annual invoice before requesting fight permits (FGT-16).');
        }

        if ($this->bouts->isEmpty()) {
            throw new RuntimeException('Add at least one fight (BUTI) before generating an invoice.');
        }

        $smallAmount = FeeType::amountFor('fight_small') ?? 50000;
        $bigAmount = FeeType::amountFor('fight_big') ?? 150000;
        $levyPerBoxer = FeeType::amountFor('boxers_levy') ?? 5000;
        $bmtPermit = FeeType::amountFor('bmt_fight_permit') ?? 100000;

        $smallCount = $this->bouts->where('size', 'small')->count();
        $bigCount = $this->bouts->where('size', 'big')->count();
        $totalFights = $this->bouts->count();

        $lines = [];
        if ($smallCount > 0) {
            $lines[] = [
                'fee_code' => 'fight_small',
                'description' => "TAPBPA Small Fight Permit ({$smallCount} BUTI)",
                'quantity' => $smallCount,
                'unit_amount' => $smallAmount,
                'receiver' => 'tapbpa',
            ];
        }
        if ($bigCount > 0) {
            $lines[] = [
                'fee_code' => 'fight_big',
                'description' => "TAPBPA Big Fight / Main Card Permit ({$bigCount} BUTI)",
                'quantity' => $bigCount,
                'unit_amount' => $bigAmount,
                'receiver' => 'tapbpa',
            ];
        }

        $lines[] = [
            'fee_code' => 'boxers_levy',
            'description' => "Boxers' Levy ({$totalFights} BUTI x 2 boxers)",
            'quantity' => $totalFights,
            'unit_amount' => $levyPerBoxer * 2,
            'receiver' => 'boxers_association',
        ];

        $lines[] = [
            'fee_code' => 'bmt_fight_permit',
            'description' => "BMT Fight Permit ({$totalFights} BUTI)",
            'quantity' => $totalFights,
            'unit_amount' => $bmtPermit,
            'receiver' => 'bmt',
        ];

        $invoice = Invoice::issueMultiLine(
            $this->user,
            $lines,
            "Fight Night: {$this->title} ({$this->event_date->format('d M Y')}, {$this->venue})"
        );

        $invoice->forceFill(['invoice_type' => 'fight_night'])->save();

        $this->forceFill([
            'invoice_id' => $invoice->id,
            'status' => 'invoiced',
        ])->save();

        return $invoice;
    }

    /** FGT-12: Issue a unique numbered fight permit once the invoice is confirmed paid. */
    public function issuePermit(?User $actor = null): self
    {
        if (filled($this->permit_number)) {
            return $this;
        }

        $year = now()->format('Y');
        $next = static::whereNotNull('permit_number')->whereYear('permit_issued_at', $year)->count() + 1;
        $permit = sprintf('PRM-%s-%04d', $year, $next);
        while (static::where('permit_number', $permit)->exists()) {
            $permit = sprintf('PRM-%s-%04d', $year, ++$next);
        }

        $this->forceFill([
            'status' => 'permit_issued',
            'permit_number' => $permit,
            'permit_issued_at' => now(),
        ])->save();

        Audit::record('fight_permit_issued', $permit . ' · ' . $this->title, $this, [
            'permit_number' => $permit,
            'invoice_id' => $this->invoice_id,
        ], $actor);

        return $this;
    }
}
