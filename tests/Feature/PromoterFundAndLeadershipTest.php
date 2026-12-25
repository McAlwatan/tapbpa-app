<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoterFundAndLeadershipTest extends TestCase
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

    public function test_promoter_fund_applies_only_to_promoters_and_issues_1m_invoice(): void
    {
        $promoter = $this->makeUser(Role::Promoter, '0755000101');
        $agent = $this->makeUser(Role::Agent, '0755000102');

        MemberProfile::forUser($promoter)->forceFill(['status' => MemberStatus::Active])->save();
        MemberProfile::forUser($agent)->forceFill(['status' => MemberStatus::Active])->save();

        // Command issues 1,000,000 TZS invoice ONLY for Promoter, NOT for Agent
        $this->artisan('tapbpa:issue-promoter-fund')->assertSuccessful();

        $pInv = Invoice::where('user_id', $promoter->id)->where('invoice_type', 'promoter_fund')->first();
        $aInv = Invoice::where('user_id', $agent->id)->where('invoice_type', 'promoter_fund')->first();

        $this->assertNotNull($pInv);
        $this->assertSame(1000000, (int) $pInv->amount);
        $this->assertNull($aInv);

        // Promoter can open /member/promoter-fund-status; Agent gets 403
        $this->actingAs($promoter)->get('/member/promoter-fund-status')->assertOk()->assertSee('1,000,000');
        $resp = $this->actingAs($agent)->get('/member/promoter-fund-status');
        $this->assertTrue(in_array($resp->getStatusCode(), [302, 403], true));
        $this->actingAs($agent)->post('/member/promoter-fund/pay')->assertForbidden();
    }

    public function test_contact_page_shows_leadership_phones_and_no_keko_address(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('Keko')
            ->assertDontSee('Ngomati')
            ->assertSee('Dar es Salaam')
            ->assertSee('+255 784 783 628')
            ->assertSee('+255 692 903 810')
            ->assertSee('+255 719 762 606');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Keko');
    }
}
