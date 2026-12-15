<?php

namespace App\Support;

use App\Enums\MemberStatus;
use App\Models\MemberProfile;
use App\Models\User;

class Home
{
    /**
     * Where a signed-in person lands: office staff go to /office, active members to /member,
     * and everyone else to the onboarding screen.
     */
    public static function for(User $user): string
    {
        if ($user->role->isOffice()) {
            return '/office';
        }

        $active = MemberProfile::where('user_id', $user->id)
            ->where('status', MemberStatus::Active->value)
            ->exists();

        return $active ? '/member' : '/onboarding';
    }
}
