<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\FightNight;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Models\PaymentSubmission;
use App\Models\PromotionOrganisation;
use App\Models\User;
use App\Support\MemberGate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage2AnnualAndFightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_july_annual_invoice_command_issues_two_line_invoice_and_gates_overdue_members(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter, 'is_active' => true]);
        $profile = MemberProfile::forUser($promoter);
        $profile->status = MemberStatus::Active;
        $profile->save();

        // ANN-01 / ANN-09: Run for test date 2027-07-01
        $this->artisan('tapbpa:issue-annual-invoices', ['--date' => '2027-07-01'])
            ->assertExitCode(0);

        $invoice = Invoice::where('user_id', $promoter->id)
            ->where('invoice_type', 'annual')
            ->where('financial_year', '2027/2028')
            ->firstOrFail();

        $this->assertEquals(130000, $invoice->amount);
        $breakdown = $invoice->receiverBreakdown();
        $this->assertEquals(30000, $breakdown['tapbpa']);
        $this->assertEquals(100000, $breakdown['bmt']);

        // Idempotent: running again does not duplicate
        $this->artisan('tapbpa:issue-annual-invoices', ['--date' => '2027-07-01'])->assertExitCode(0);
        $this->assertEquals(1, Invoice::where('user_id', $promoter->id)->where('invoice_type', 'annual')->count());

        // GATE-06: Within grace period (July 15) -> not restricted; after grace period (Sep 15) -> restricted!
        $this->assertFalse(MemberGate::isRestricted($promoter, CarbonImmutable::parse('2027-07-15')));
        $this->assertTrue(MemberGate::isRestricted($promoter, CarbonImmutable::parse('2027-09-15')));
    }

    public function test_fight_night_worked_example_invoices_three_receivers_and_issues_verifiable_permit_on_payment(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter, 'is_active' => true]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);
        $treasurer = User::factory()->create(['role' => Role::MwekaHazina]);

        $org = new PromotionOrganisation([
            'name' => 'Dar Pro Boxing Ltd',
            'founder_name' => 'Hassan Juma',
            'brela_number' => 'BRELA-555',
        ]);
        $org->user_id = $promoter->id;
        $org->save();
        $org->approve($katibu);

        $night = new FightNight([
            'promotion_organisation_id' => $org->id,
            'title' => 'Dar Championship Night',
            'event_date' => '2027-02-20',
            'venue' => 'Next Door Arena',
            'city' => 'Dar es Salaam',
        ]);
        $night->user_id = $promoter->id;
        $night->save();

        // SRS §8.2 worked example: 2 small fights + 1 big main card = 580,000 TZS
        $night->bouts()->create(['boxer_red_name' => 'Boxer A', 'boxer_blue_name' => 'Boxer B', 'rounds' => 6, 'size' => 'small']);
        $night->bouts()->create(['boxer_red_name' => 'Boxer C', 'boxer_blue_name' => 'Boxer D', 'rounds' => 8, 'size' => 'small']);
        $night->bouts()->create(['boxer_red_name' => 'Boxer E', 'boxer_blue_name' => 'Boxer F', 'rounds' => 12, 'size' => 'big', 'is_main_card' => true]);

        $invoice = $night->generateInvoice();
        $this->assertEquals(580000, $invoice->amount);
        $this->assertEquals([
            'tapbpa' => 250000,
            'boxers_association' => 30000,
            'bmt' => 300000,
        ], $invoice->receiverBreakdown());

        // Confirm payment -> automatically issues PRM-YYYY-XXXX fight permit (FGT-12)!
        $payment = PaymentSubmission::create([
            'invoice_id' => $invoice->id,
            'user_id' => $promoter->id,
            'channel' => 'clickpesa_ussd',
            'provider_reference' => 'CP-FIGHT-001',
            'amount' => 580000,
            'status' => 'pending',
        ]);
        $invoice->markPaid($payment, $treasurer);

        $night->refresh();
        $this->assertEquals('permit_issued', $night->status);
        $this->assertStringStartsWith('PRM-', (string) $night->permit_number);

        // Printable permit (authenticated) + Public verification by permit number (FGT-15)
        $this->actingAs($promoter)->get(route('fights.permit', $night))->assertOk()->assertSee($night->permit_number);
        $this->get(route('fights.permit.verify', $night->permit_number))
            ->assertOk()
            ->assertSee('Dar Championship Night')
            ->assertSee('Dar Pro Boxing Ltd');
    }
}
