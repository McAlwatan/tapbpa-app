<?php

namespace App\Filament\Member\Pages;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Support\FinancialYear;
use App\Support\MemberGate;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.member.dashboard';

    public function getViewData(): array
    {
        $user = auth()->user();
        $profile = MemberProfile::forUser($user);
        $fy = FinancialYear::forDate();
        $isCovered = $profile->isCoveredForAnnualYear($fy);
        $currentAnnualInvoice = MemberGate::currentAnnualInvoice($user);

        $unpaidInvoices = Invoice::query()
            ->with('lines')
            ->where('user_id', $user->id)
            ->whereNotIn('status', [InvoiceStatus::Paid->value, InvoiceStatus::Cancelled->value])
            ->latest('id')
            ->get();

        $paidCount = Invoice::query()
            ->where('user_id', $user->id)
            ->where('status', InvoiceStatus::Paid->value)
            ->count();

        [, $endYear] = array_map('intval', explode('/', $fy));

        return [
            'user' => $user,
            'profile' => $profile,
            'fy' => $fy,
            'nextRenewalDate' => "1 July {$endYear}",
            'isCovered' => $isCovered,
            'currentAnnualInvoice' => $currentAnnualInvoice,
            'unpaidInvoices' => $unpaidInvoices,
            'paidCount' => $paidCount,
            'isEn' => app()->getLocale() === 'en',
        ];
    }
}
