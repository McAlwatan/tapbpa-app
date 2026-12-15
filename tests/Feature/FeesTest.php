<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\FeeType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsIn;
use Tests\TestCase;

class FeesTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private static int $counter = 500;

    private function staff(Role $role): User
    {
        self::$counter++;

        return User::create([
            'name' => 'Test ' . $role->value,
            'phone' => '07' . str_pad((string) self::$counter, 8, '0', STR_PAD_LEFT),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    public function test_the_known_fees_are_in_place(): void
    {
        $this->assertSame(280000, FeeType::amountFor('registration'));
        $this->assertSame(30000, FeeType::amountFor('annual_tapbpa'));
        $this->assertSame(100000, FeeType::amountFor('annual_bmt'));
        $this->assertSame(50000, FeeType::amountFor('permit_small'));
        $this->assertSame(150000, FeeType::amountFor('permit_big'));
        $this->assertSame(100000, FeeType::amountFor('bmt_permit'));
        $this->assertSame(5000, FeeType::amountFor('boxers_levy'));
    }

    public function test_fees_that_are_not_decided_yet_are_empty_and_switched_off(): void
    {
        foreach (['extra_organisation', 'boxer_abroad'] as $code) {
            $fee = FeeType::where('code', $code)->firstOrFail();

            $this->assertNull($fee->amount);
            $this->assertFalse($fee->is_active);
            $this->assertNull(FeeType::amountFor($code));
        }
    }

    public function test_money_is_split_between_tapbpa_bmt_and_the_boxers_association(): void
    {
        $this->assertEqualsCanonicalizing(
            ['tapbpa', 'bmt', 'boxers_association'],
            FeeType::query()->distinct()->pluck('beneficiary')->all(),
        );
    }

    public function test_changing_a_fee_is_written_to_the_activity_log(): void
    {
        $katibu = $this->staff(Role::Katibu);
        $this->signedInAs($katibu);

        FeeType::where('code', 'registration')->firstOrFail()->update(['amount' => 300000]);

        $log = ActivityLog::where('action', 'fee_changed')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($katibu->id, $log->user_id);
        $this->assertSame(280000, $log->properties['amount']['old']);
        $this->assertSame(300000, $log->properties['amount']['new']);
        $this->assertSame(300000, FeeType::amountFor('registration'));
    }

    public function test_payment_settings_have_sensible_starting_values(): void
    {
        $this->assertSame('TAPBPA', Setting::get('bank_account_name'));
        $this->assertSame('7', Setting::get('year_start_month'));
        $this->assertNull(Setting::get('bank_account_number'));
        $this->assertSame('fallback', Setting::get('does_not_exist', 'fallback'));
    }

    public function test_changing_a_payment_setting_is_logged(): void
    {
        $this->signedInAs($this->staff(Role::Mwenyekiti));

        Setting::where('key', 'usd_rate')->firstOrFail()->update(['value' => '2650']);

        $this->assertTrue(ActivityLog::where('action', 'setting_changed')->exists());
        $this->assertSame('2650', Setting::get('usd_rate'));
    }

    public function test_who_can_open_the_fee_and_payment_screens(): void
    {
        $fee = FeeType::firstOrFail();

        $this->signedInAs($this->staff(Role::Mwenyekiti))->get('/office/fee-types')->assertOk();
        $this->signedInAs($this->staff(Role::Katibu))->get("/office/fee-types/{$fee->id}/edit")->assertOk();

        // The Mweka Hazina can read but not change.
        $this->signedInAs($this->staff(Role::MwekaHazina))->get('/office/fee-types')->assertOk();
        $this->signedInAs($this->staff(Role::MwekaHazina))->get("/office/fee-types/{$fee->id}/edit")->assertForbidden();

        $setting = Setting::firstOrFail();
        $this->signedInAs($this->staff(Role::Mwenyekiti))->get('/office/settings')->assertOk();
        $this->signedInAs($this->staff(Role::Katibu))->get("/office/settings/{$setting->id}/edit")->assertOk();
        $this->signedInAs($this->staff(Role::MwekaHazina))->get("/office/settings/{$setting->id}/edit")->assertForbidden();

        $this->signedInAs($this->staff(Role::KatibuMsaidizi))->get('/office/fee-types')->assertForbidden();
        $this->signedInAs($this->staff(Role::KatibuMsaidizi))->get('/office/settings')->assertForbidden();
    }
}
