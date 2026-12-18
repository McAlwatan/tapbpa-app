<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/** GATE-01..GATE-06: Checks unpaid annual fees and configurable grace period restrictions. */
class MemberGate
{
    public static function currentAnnualInvoice(User $user, ?CarbonInterface $at = null): ?Invoice
    {
        $fy = FinancialYear::forDate($at);

        return Invoice::where('user_id', $user->id)
            ->where('invoice_type', 'annual')
            ->where('financial_year', $fy)
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->latest('id')
            ->first();
    }

    public static function hasUnpaidAnnualFee(User $user, ?CarbonInterface $at = null): bool
    {
        $inv = static::currentAnnualInvoice($user, $at);

        return $inv !== null && $inv->status !== InvoiceStatus::Paid;
    }

    /**
     * GATE-02 / GATE-03 / GATE-06: Restricted only when an annual invoice is unpaid AND past due + grace period.
     */
    public static function isRestricted(User $user, ?CarbonInterface $at = null): bool
    {
        $inv = static::currentAnnualInvoice($user, $at);
        if (! $inv || $inv->status === InvoiceStatus::Paid) {
            return false;
        }

        $now = $at ?? now();
        $graceDays = 30;
        if (Schema::hasTable('settings')) {
            $val = Setting::where('key', 'annual_grace_days')->value('value');
            if (is_numeric($val)) {
                $graceDays = max(0, (int) $val);
            }
        }

        $deadline = ($inv->due_at ?? $inv->created_at)->copy()->addDays($graceDays);

        return $now->greaterThan($deadline);
    }
}
