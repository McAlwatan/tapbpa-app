<?php

namespace App\Http\Middleware;

use App\Enums\MemberStatus;
use App\Models\MemberProfile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberActive
{
    /** Promoters and agents reach their dashboard only once their application is active. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->role->isOffice()) {
            $profile = MemberProfile::forUser($user);

            if ($profile->status !== MemberStatus::Active) {
                return redirect()->route('onboarding');
            }
        }

        return $next($request);
    }
}
