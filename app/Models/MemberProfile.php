<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Models\FeeType;
use App\Support\FinancialYear;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MemberProfile extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $attributes = ['status' => 'onboarding'];

    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'is_existing_member' => 'boolean',
            'existing_register_confirmed_at' => 'datetime',
            'registration_waived_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'brela_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MemberDocument::class, 'user_id', 'user_id');
    }

    /** Every member has one profile, created the first time it is needed. */
    public static function forUser(User $user): self
    {
        $profile = static::where('user_id', $user->id)->first();

        if (! $profile) {
            // user_id is protected from mass assignment, so it has to be set directly.
            $profile = new static();
            $profile->user_id = $user->id;
            $profile->save();
        }

        return $profile->setRelation('user', $user);
    }

    /**
     * What still has to be filled in before the application can be sent.
     * Entries are either a field name or "doc:<code>".
     */
    public function missingItems(): array
    {
        $missing = [];

        foreach (['region', 'brela_number'] as $field) {
            if (blank($this->{$field})) {
                $missing[] = $field;
            }
        }

        $uploaded = MemberDocument::where('user_id', $this->user_id)->pluck('document_type_id')->all();

        foreach (DocumentType::forRole($this->user->role)->where('is_required', true)->get() as $type) {
            if (! in_array($type->id, $uploaded, true)) {
                $missing[] = 'doc:' . $type->code;
            }
        }

        return $missing;
    }

    /** Approve the application (marks Approved — awaiting payment; M7 invoice hooks in here). */
    public function approve(User $reviewer, ?string $note = null): void
    {
        $cleanNote = filled($note) ? trim($note) : null;

        $this->forceFill([
            'status' => MemberStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'approved_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        $this->loadMissing('user');
        if ($this->user) {
            Invoice::issueFor($this->user, 'registration');
        }

        Audit::record('application_approved', $cleanNote ?? 'Application approved', $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Send the application back to the applicant with a required correction note. */
    public function requestCorrection(User $reviewer, string $note): void
    {
        $cleanNote = trim($note);

        $this->forceFill([
            'status' => MemberStatus::NeedsCorrection,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        Audit::record('application_needs_correction', $cleanNote, $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Reject the application with a written reason. */
    public function reject(User $reviewer, string $note): void
    {
        $cleanNote = trim($note);

        $this->forceFill([
            'status' => MemberStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        Audit::record('application_rejected', $cleanNote, $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Full submission and review history for this application from the activity log. */
    public function decisionHistory(): Collection
    {
        return ActivityLog::with('user')
            ->where('subject_type', static::class)
            ->where('subject_id', $this->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function brelaVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'brela_verified_by');
    }

    /** Record that an official verified this applicant's BRELA number on ors.brela.go.tz. */
    public function markBrelaVerified(User $by): void
    {
        $this->forceFill([
            'brela_verified_at' => now(),
            'brela_verified_by' => $by->id,
        ])->save();

        Audit::record('brela_verified', (string) $this->brela_number, $this, [
            'member_user_id' => $this->user_id,
            'brela_number' => $this->brela_number,
            'brela_entity_type' => $this->brela_entity_type,
        ], $by);
    }

    /** ONB-13: Find any other member profiles sharing the exact same BRELA number. */
    public function duplicateBrelaMatches(): Collection
    {
        if (blank($this->brela_number)) {
            return collect();
        }

        return static::with('user:id,name')
            ->where('id', '!=', $this->id)
            ->where('brela_number', trim((string) $this->brela_number))
            ->get();
    }

    /**
     * Covered for the given Financial Year (1 July - 30 June) if:
     * 1) annual_covered_until_fy matches $fy (e.g. Treasurer confirmed offline payment), OR
     * 2) an annual invoice for $fy is Paid, OR
     * 3) the member paid their initial Registration fee within $fy (new member waits until next July 1).
     */
    public function isCoveredForAnnualYear(?string $fy = null): bool
    {
        $fy ??= FinancialYear::forDate();

        if ($this->annual_covered_until_fy === $fy) {
            return true;
        }

        $paidAnnual = Invoice::where('user_id', $this->user_id)
            ->where('invoice_type', 'annual')
            ->where('financial_year', $fy)
            ->where('status', InvoiceStatus::Paid->value)
            ->exists();

        if ($paidAnnual) {
            return true;
        }

        [$startYear, $endYear] = array_map('intval', explode('/', $fy));
        $fyStart = \Carbon\CarbonImmutable::create($startYear, 7, 1, 0, 0, 0);
        $fyEnd = \Carbon\CarbonImmutable::create($endYear, 6, 30, 23, 59, 59);

        return Invoice::where('user_id', $this->user_id)
            ->where('status', InvoiceStatus::Paid->value)
            ->whereHas('feeType', fn ($q) => $q->where('code', 'registration'))
            ->whereBetween('paid_at', [$fyStart, $fyEnd])
            ->exists();
    }

    /** Option A — Step 1 (Katibu Mkuu / Mwenyekiti): confirm member is on the old TAPBPA register. */
    public function confirmExistingRegister(User $official, ?string $note = null): void
    {
        $this->forceFill([
            'is_existing_member' => true,
            'status' => MemberStatus::AwaitingTreasurerWaiver,
            'existing_register_confirmed_at' => now(),
            'existing_register_confirmed_by' => $official->id,
            'reviewed_by' => $official->id,
            'reviewed_at' => now(),
            'review_note' => $note ?: 'Confirmed on existing TAPBPA register; awaiting Treasurer 280,000 TZS waiver.',
        ])->save();

        \App\Support\Audit::record('existing_member_register_confirmed', $official, $this, [
            'member_user_id' => $this->user_id,
            'legacy_member_number' => $this->legacy_member_number,
            'legacy_joined_year' => $this->legacy_joined_year,
            'note' => $note,
        ]);
    }

    /**
     * Option A — Step 2 (Mweka Hazina): confirm prior 280k payment, waive registration fee, activate member,
     * and either mark current FY annual fee paid offline or immediately issue the 130,000 TZS annual invoice.
     */
    public function waiveRegistrationAndActivate(User $treasurer, string $note, bool $annualFeeAlreadyPaidOffline = false): ?Invoice
    {
        $fy = FinancialYear::forDate();

        $this->forceFill([
            'is_existing_member' => true,
            'status' => MemberStatus::Active,
            'registration_waived_at' => now(),
            'registration_waived_by' => $treasurer->id,
            'registration_waiver_note' => $note,
            'annual_covered_until_fy' => $annualFeeAlreadyPaidOffline ? $fy : $this->annual_covered_until_fy,
        ])->save();

        $issuedAnnual = null;

        if (! $annualFeeAlreadyPaidOffline && ! $this->isCoveredForAnnualYear($fy)) {
            $tapbpaFee = FeeType::amountFor('annual_tapbpa') ?? 30000;
            $bmtFee = FeeType::amountFor('annual_bmt') ?? 100000;

            $issuedAnnual = Invoice::issueMultiLine($this->user, [
                [
                    'fee_code' => 'annual_tapbpa',
                    'description' => "TAPBPA Annual Subscription ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $tapbpaFee,
                    'receiver' => 'tapbpa',
                ],
                [
                    'fee_code' => 'annual_bmt',
                    'description' => "BMT Annual Subscription ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $bmtFee,
                    'receiver' => 'bmt',
                ],
            ], "Annual Subscriptions for Financial Year {$fy}", now()->addDays(30));

            $issuedAnnual->forceFill([
                'invoice_type' => 'annual',
                'financial_year' => $fy,
            ])->save();
        }

        \App\Support\Audit::record('registration_fee_waived', $treasurer, $this, [
            'member_user_id' => $this->user_id,
            'note' => $note,
            'annual_paid_offline' => $annualFeeAlreadyPaidOffline,
            'financial_year' => $fy,
            'issued_annual_invoice_id' => $issuedAnnual?->id,
        ]);

        return $issuedAnnual;
    }
}
