<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\FinancialYear;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExistingMemberWaiverAndAnnualCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role, string $phone): User
    {
        return User::create([
            'name' => $role->value . ' ' . substr($phone, -4),
            'phone' => $phone,
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    public function test_new_member_paying_registration_in_current_fy_is_covered_until_next_july(): void
    {
        $regFee = FeeType::firstOrCreate(
            ['code' => 'registration'],
            ['name_sw' => 'Ada ya Usajili', 'name_en' => 'Registration Fee', 'amount' => 280000, 'receiver' => 'tapbpa', 'is_active' => true]
        );

        $promoter = $this->makeUser(Role::Promoter, '0711000101');
        $profile = MemberProfile::forUser($promoter);
        $profile->forceFill(['status' => MemberStatus::Active])->save();

        // Paid initial registration in December 2026 (inside 2026/2027 FY)
        $inv = Invoice::create([
            'reference' => 'TAP-2026-9001',
            'verify_token' => 'tok-test-9001',
            'user_id' => $promoter->id,
            'fee_type_id' => $regFee->id,
            'description' => 'Initial Registration',
            'amount' => 280000,
            'status' => InvoiceStatus::Paid,
            'paid_at' => CarbonImmutable::parse('2026-12-20 10:00:00'),
        ]);

        // Covered for 2026/2027, NOT covered for 2027/2028
        $this->assertTrue($profile->isCoveredForAnnualYear('2026/2027'));
        $this->assertFalse($profile->isCoveredForAnnualYear('2027/2028'));

        // Running annual invoice command in Dec 2026 skips this new member
        $this->artisan('tapbpa:issue-annual-invoices', ['--date' => '2026-12-24'])->assertSuccessful();
        $this->assertSame(0, Invoice::where('user_id', $promoter->id)->where('invoice_type', 'annual')->where('financial_year', '2026/2027')->count());

        // Running annual invoice command on 1 July 2027 issues the 2027/2028 annual fee (30k + 100k = 130k)
        $this->artisan('tapbpa:issue-annual-invoices', ['--date' => '2027-07-01'])->assertSuccessful();
        $annual = Invoice::where('user_id', $promoter->id)->where('invoice_type', 'annual')->where('financial_year', '2027/2028')->first();
        $this->assertNotNull($annual);
        $this->assertSame(130000, (int) $annual->amount);
    }

    public function test_option_a_two_step_existing_member_waiver_skips_280k_and_bills_130k_if_unpaid(): void
    {
        $katibu = $this->makeUser(Role::Katibu, '0711000201');
        $treasurer = $this->makeUser(Role::MwekaHazina, '0711000202');
        $oldPromoter = $this->makeUser(Role::Promoter, '0711000203');

        $profile = MemberProfile::forUser($oldPromoter);
        $profile->forceFill([
            'status' => MemberStatus::Submitted,
            'is_existing_member' => true,
            'legacy_member_number' => 'TAP-OLD-045',
            'legacy_joined_year' => '2024',
        ])->save();

        // Step 1: Katibu Mkuu confirms on old register -> routes to Treasurer, NO 280k invoice issued
        $profile->confirmExistingRegister($katibu, 'Verified on 2024 hardcopy register');
        $profile->refresh();
        $this->assertSame(MemberStatus::AwaitingTreasurerWaiver, $profile->status);
        $this->assertSame(0, Invoice::where('user_id', $oldPromoter->id)->count());

        // Step 2: Mweka Hazina waives 280k, activates member, marks current FY annual fee NOT yet paid offline -> issues 130k
        $issued = $profile->waiveRegistrationAndActivate($treasurer, 'Prior 280k confirmed in 2024 cashbook', false);
        $profile->refresh();

        $this->assertSame(MemberStatus::Active, $profile->status);
        $this->assertNotNull($profile->registration_waived_at);
        $this->assertNotNull($issued);
        $this->assertSame('annual', $issued->invoice_type);
        $this->assertSame(130000, (int) $issued->amount);
        $this->assertSame(30000, (int) $issued->lines()->where('receiver', 'tapbpa')->sum('line_total'));
        $this->assertSame(100000, (int) $issued->lines()->where('receiver', 'bmt')->sum('line_total'));
    }

    public function test_member_dashboard_shows_guided_payment_steps_and_130k_breakdown(): void
    {
        $promoter = $this->makeUser(Role::Promoter, '0711000301');
        $profile = MemberProfile::forUser($promoter);
        $profile->forceFill(['status' => MemberStatus::Active])->save();

        $fy = FinancialYear::forDate();
        $inv = Invoice::issueMultiLine($promoter, [
            ['fee_code' => 'annual_tapbpa', 'description' => "TAPBPA Annual Subscription ({$fy})", 'quantity' => 1, 'unit_amount' => 30000, 'receiver' => 'tapbpa'],
            ['fee_code' => 'annual_bmt', 'description' => "BMT Annual Subscription ({$fy})", 'quantity' => 1, 'unit_amount' => 100000, 'receiver' => 'bmt'],
        ], "Annual Subscriptions for Financial Year {$fy}", now()->addDays(30));
        $inv->forceFill(['invoice_type' => 'annual', 'financial_year' => $fy])->save();

        $this->actingAs($promoter)
            ->get('/member')
            ->assertOk()
            ->assertSee('130,000')
            ->assertSee($inv->reference)
            ->assertSee(route('invoices.show', $inv), false);
    }
}
