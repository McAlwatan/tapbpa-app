<?php

namespace Tests\Concerns;

use App\Models\User;

trait SignsIn
{
    /**
     * Sign in as a user with a clean session. Laravel keeps one session for a whole test, and the
     * dashboards log out anyone whose password hash differs from the one stored there, so a second
     * user in the same test would be bounced to the login page without this.
     */
    protected function signedInAs(User $user): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user);
    }
}
