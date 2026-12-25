<?php

namespace App\Filament\Member\Pages;

use App\Enums\Role;
use App\Filament\Pages\PromoterFundStatus as BasePromoterFundStatus;

/** Visible inside /member strictly to Promoters (Agents do not pay the Promoter Fund). */
class PromoterFundStatus extends BasePromoterFundStatus
{
    public static function canAccess(): bool
    {
        return auth()->user()?->role === Role::Promoter;
    }
}
