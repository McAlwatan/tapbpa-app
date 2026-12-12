<?php

namespace App\Support;

use App\Models\User;

class Home
{
    /** Where a signed-in person lands: office staff go to /office, members to /member. */
    public static function for(User $user): string
    {
        return $user->role->isOffice() ? '/office' : '/member';
    }
}
