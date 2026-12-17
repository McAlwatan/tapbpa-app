<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case PendingConfirmation = 'pending_confirmation';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('portal.invoices.statuses.' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::PendingConfirmation => 'warning',
            self::Rejected => 'danger',
            default => 'gray',
        };
    }

    public function isPayable(): bool
    {
        return in_array($this, [self::Unpaid, self::Rejected], true);
    }
}
