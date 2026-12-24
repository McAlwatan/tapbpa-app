<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Onboarding = 'onboarding';
    case Submitted = 'submitted';
    case NeedsCorrection = 'needs_correction';
    case Rejected = 'rejected';
    case Approved = 'approved';
    case PaymentPending = 'payment_pending';
    case AwaitingTreasurerWaiver = 'awaiting_treasurer_waiver';
    case Active = 'active';

    /** The applicant can still change their details and documents. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Onboarding, self::NeedsCorrection], true);
    }

    public function label(): string
    {
        return __('portal.status.' . $this->value);
    }

    /** Position on the four-step strip shown to the applicant. */
    public function step(): int
    {
        return match ($this) {
            self::Onboarding, self::NeedsCorrection, self::Rejected => 1,
            self::Submitted => 2,
            self::Approved, self::PaymentPending, self::AwaitingTreasurerWaiver => 3,
            self::Active => 4,
        };
    }
}
