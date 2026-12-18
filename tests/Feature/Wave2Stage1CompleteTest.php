<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Donation;
use App\Models\PublicProfile;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Wave2Stage1CompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_donation_flow_respects_anonymous_privacy_and_issues_receipt(): void
    {
        $res = $this->post('/donate', [
            'donor_name' => 'Amina Ally',
            'is_anonymous' => false,
            'show_amount_publicly' => true,
            'phone' => '+255712333444',
            'amount' => 75000,
            'message' => 'Keep boxing strong!',
        ]);

        $donation = Donation::firstOrFail();
        $res->assertRedirect(route('site.donate.track', $donation->tracking_token));
        $this->assertStringStartsWith('DON-', $donation->reference);

        // Before confirmation, donor is not listed publicly
        $this->get('/donate')->assertOk()->assertDontSee('Amina Ally');

        // Submit payment slip reference
        $this->post(route('site.donate.slip', $donation->tracking_token), [
            'payment_reference' => 'CRDB-TX-998877',
        ])->assertRedirect();
        $this->assertEquals('pending_confirmation', $donation->fresh()->status);

        // Mweka Hazina confirms -> receipt issued & appears publicly WITHOUT phone number
        $treasurer = User::factory()->create(['role' => Role::MwekaHazina]);
        $donation->confirm($treasurer);
        $this->assertNotNull($donation->fresh()->receipt_number);

        $this->get('/donate')
            ->assertOk()
            ->assertSee('Amina Ally')
            ->assertSee('75,000 TZS')
            ->assertDontSee('+255712333444');
    }

    public function test_sponsor_only_appears_publicly_after_both_payment_confirmed_and_approved(): void
    {
        $this->post('/sponsors', [
            'organization_name' => 'Kilimanjaro Sports Gear',
            'website_url' => 'https://example.com',
            'contact_phone' => '+255712555666',
            'amount' => 500000,
            'message' => 'Proud boxing partner',
        ])->assertRedirect();

        $sponsor = Sponsor::firstOrFail();
        $this->get('/sponsors')->assertOk()->assertDontSee('Kilimanjaro Sports Gear');

        $treasurer = User::factory()->create(['role' => Role::MwekaHazina]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);

        // Confirmed payment alone is not enough (SPO-03)
        $sponsor->confirmPayment($treasurer);
        $this->get('/sponsors')->assertOk()->assertDontSee('Kilimanjaro Sports Gear');

        // Approved by Katibu -> now visible publicly (without phone)
        $sponsor->approveForPublic($katibu);
        $this->get('/sponsors')
            ->assertOk()
            ->assertSee('Kilimanjaro Sports Gear')
            ->assertDontSee('+255712555666');
    }

    public function test_leadership_patrons_and_advisory_board_page_renders_profiles(): void
    {
        PublicProfile::create([
            'group_type' => 'current_leader',
            'name' => 'Mwenyekiti Sample',
            'role_sw' => 'Mwenyekiti wa Taifa',
            'role_en' => 'National Chairperson',
            'years_served' => '2022–Present',
            'is_published' => true,
        ]);

        $this->get('/leadership')
            ->assertOk()
            ->assertSee('Mwenyekiti Sample')
            ->assertSee('2022–Present');
    }
}
