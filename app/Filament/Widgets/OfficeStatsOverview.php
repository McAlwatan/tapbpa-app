<?php

namespace App\Filament\Widgets;

use App\Enums\MemberStatus;
use App\Models\ContactMessage;
use App\Models\MemberProfile;
use App\Models\PaymentSubmission;
use App\Models\PromotionOrganisation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** LST-06 / REV-10: Live Office Dashboard KPI counters. */
class OfficeStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $isEn = app()->getLocale() === 'en';

        $waitingApps = MemberProfile::where('status', MemberStatus::Submitted->value)->count();
        $waitingOrgs = PromotionOrganisation::where('status', 'pending')->count();
        $waitingPayments = PaymentSubmission::where('status', 'pending')->count();
        $activeMembers = MemberProfile::where('status', MemberStatus::Active->value)->count();
        $unreadMessages = ContactMessage::where('is_read', false)->count();

        return [
            Stat::make($isEn ? 'Waiting Applications' : 'Maombi Yanayosubiri', (string) $waitingApps)
                ->color($waitingApps > 0 ? 'warning' : 'success'),
            Stat::make($isEn ? 'Waiting Payments' : 'Malipo Yanayosubiri', (string) $waitingPayments)
                ->color($waitingPayments > 0 ? 'warning' : 'success'),
            Stat::make($isEn ? 'Waiting Organisations' : 'Kampuni Zinazosubiri', (string) $waitingOrgs)
                ->color($waitingOrgs > 0 ? 'info' : 'gray'),
            Stat::make($isEn ? 'Active Members' : 'Wanachama Hai', (string) $activeMembers)
                ->description($unreadMessages > 0 ? ($unreadMessages . ($isEn ? ' unread website messages' : ' ujumbe mpya wa tovuti')) : null)
                ->color('primary'),
        ];
    }
}
