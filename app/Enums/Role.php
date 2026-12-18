<?php

namespace App\Enums;

enum Role: string
{
    case Mwenyekiti = 'mwenyekiti';
    case Katibu = 'katibu';
    case KatibuMsaidizi = 'katibu_msaidizi';
    case MwekaHazina = 'mweka_hazina';
    case Promoter = 'promoter';
    case Agent = 'agent';

    public function isOffice(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::KatibuMsaidizi, self::MwekaHazina], true);
    }

    /** Only the two top officials can read the activity log (proposal, to be confirmed with the client). */
    public function canViewAuditLog(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu], true);
    }

    /** Fees and payment details: the Mweka Hazina can read them, only the top two officials can change them. */
    public function canViewFees(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::MwekaHazina], true);
    }

    public function canManageFees(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu], true);
    }

    /** Reading applicants' uploaded documents and opening the review queue. */
    public function canViewMemberDocuments(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::KatibuMsaidizi], true);
    }

    public function canViewApplications(): bool
    {
        return $this->canViewMemberDocuments();
    }

    /** Approving, sending back for correction, or rejecting membership applications (Katibu & Mwenyekiti). */
    public function canReviewApplications(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu], true);
    }

    /** Viewing invoices, payment submissions, and financial ledgers. */
    public function canViewPayments(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::MwekaHazina], true);
    }

    /** Only the Mweka Hazina can confirm or reject manual payment submissions. */
    public function canVerifyPayments(): bool
    {
        return $this === self::MwekaHazina;
    }

    /** Managing public website news, events/fights, gallery, and contact messages. */
    public function canManageWebsite(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::KatibuMsaidizi], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Mwenyekiti => 'Mwenyekiti',
            self::Katibu => 'Katibu',
            self::KatibuMsaidizi => 'Katibu Msaidizi',
            self::MwekaHazina => 'Mweka Hazina',
            self::Promoter => 'Promota',
            self::Agent => 'Wakala',
        };
    }
}
