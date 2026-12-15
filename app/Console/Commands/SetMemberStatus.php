<?php

namespace App\Console\Commands;

use App\Enums\MemberStatus;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;

class SetMemberStatus extends Command
{
    protected $signature = 'tapbpa:set-status {phone : The member phone number} {status : onboarding, submitted, needs_correction, rejected, approved, payment_pending or active} {--note= : A note from the office, shown to the applicant}';

    protected $description = 'Set an application status by hand (for testing the onboarding screens)';

    public function handle(): int
    {
        $status = MemberStatus::tryFrom((string) $this->argument('status'));

        if (! $status) {
            $this->error('Unknown status. Use one of: ' . implode(', ', array_column(MemberStatus::cases(), 'value')));

            return self::FAILURE;
        }

        $user = User::where('phone', Phone::normalize((string) $this->argument('phone')))->first();

        if (! $user) {
            $this->error('No user with that phone number.');

            return self::FAILURE;
        }

        $profile = MemberProfile::forUser($user);
        $profile->forceFill(['status' => $status]);

        if ($this->option('note') !== null) {
            $profile->review_note = $this->option('note');
        }

        $profile->save();

        $this->info("{$user->name} is now: {$status->value}");

        return self::SUCCESS;
    }
}
