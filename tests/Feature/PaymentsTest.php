<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SignsIn;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private static int $n = 0;

    private function makeUser(Role $role): User
    {
        self::$n++;

        return User::create([
            'name' => 'PayUser ' . self::$n,
            'phone' => '075' . str_pad((string) self::$n, 7, '0', STR_PAD_LEFT),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    public function test_approving_an_application_automatically_issues_a_locked_registration_invoice(): void
    {
        $promoter = $this->makeUser(Role::Promoter);
        $katibu = $this->makeUser(Role::Katibu);
        $profile = MemberProfile::forUser($promoter);
        $profile->update(['status' => MemberStatus::Submitted, 'submitted_at' => now()]);

        $profile->approve($katibu);

        $invoice = Invoice::where('user_id', $promoter->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame(280000, $invoice->amount);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);

        // Changing fee later must NOT alter existing invoices.
        FeeType::where('code', 'registration')->update(['amount' => 350000]);
        $this->assertSame(280000, $invoice->fresh()->amount);
    }

    public function test_clickpesa_webhook_auto_verifies_payment_issues_receipt_and_activates_member(): void
    {
        config(['services.clickpesa.mode' => 'sandbox', 'services.clickpesa.webhook_secret' => 'test-secret-123']);

        $promoter = $this->makeUser(Role::Promoter);
        $katibu = $this->makeUser(Role::Katibu);
        $profile = MemberProfile::forUser($promoter);
        $profile->update(['status' => MemberStatus::Submitted, 'submitted_at' => now()]);
        $profile->approve($katibu);

        $invoice = Invoice::where('user_id', $promoter->id)->firstOrFail();

        $payload = json_encode([
            'event' => 'PAYMENT RECEIVED',
            'data' => [
                'id' => 'CP-TX-001',
                'status' => 'SUCCESS',
                'paymentReference' => 'MPESA998877',
                'paymentPhoneNumber' => '255750000001',
                'orderReference' => $invoice->reference,
                'collectedAmount' => '280000',
                'collectedCurrency' => 'TZS',
                'channel' => 'USSD PUSH',
            ],
        ]);

        // Bad signature is rejected.
        $this->call('POST', '/webhooks/clickpesa', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CLICKPESA_SIGNATURE' => 'wrong-sig',
        ], $payload)->assertStatus(401);

        // Valid signed webhook marks invoice Paid, generates receipt, and activates member.
        $sig = hash_hmac('sha256', $payload, 'test-secret-123');
        $this->call('POST', '/webhooks/clickpesa', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CLICKPESA_SIGNATURE' => $sig,
        ], $payload)->assertOk()->assertJson(['status' => 'paid']);

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->receipt_number);
        $this->assertSame(MemberStatus::Active, $profile->fresh()->status);

        // Member dashboard is now unlocked!
        $this->signedInAs($promoter)->get('/member')->assertOk();

        // Public verification link works and never leaks phone number.
        $this->get('/verify/' . $invoice->verify_token)
            ->assertOk()
            ->assertSee($invoice->receipt_number)
            ->assertSee($promoter->name)
            ->assertDontSee($promoter->phone);
    }

    public function test_manual_slip_blocks_duplicates_and_only_mweka_hazina_can_verify(): void
    {
        Storage::fake('local');

        $agent = $this->makeUser(Role::Agent);
        $katibu = $this->makeUser(Role::Katibu);
        $treasurer = $this->makeUser(Role::MwekaHazina);

        $profile = MemberProfile::forUser($agent);
        $profile->update(['status' => MemberStatus::Submitted, 'submitted_at' => now()]);
        $profile->approve($katibu);

        $invoice = Invoice::where('user_id', $agent->id)->firstOrFail();

        $slip = UploadedFile::fake()->create('slip.pdf', 50, 'application/pdf');
        $this->signedInAs($agent)
            ->post(route('invoices.manual', $invoice), [
                'provider_reference' => 'CRDB-112233',
                'paid_date' => now()->toDateString(),
                'amount' => 280000,
                'slip' => $slip,
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(InvoiceStatus::PendingConfirmation, $invoice->fresh()->status);

        $submission = PaymentSubmission::where('invoice_id', $invoice->id)->firstOrFail();

        // Katibu cannot reject/verify manual payments; only Mweka Hazina can.
        $this->assertFalse($katibu->role->canVerifyPayments());
        $this->assertTrue($treasurer->role->canVerifyPayments());

        // Mweka Hazina confirms -> invoice Paid + member Active.
        $invoice->markPaid($submission, $treasurer);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(MemberStatus::Active, $profile->fresh()->status);

        // Second invoice cannot reuse CRDB-112233.
        $inv2 = Invoice::issueFor($agent, 'annual_tapbpa');
        $this->signedInAs($agent)
            ->post(route('invoices.manual', $inv2), [
                'provider_reference' => 'CRDB-112233',
                'paid_date' => now()->toDateString(),
                'amount' => 30000,
                'slip' => UploadedFile::fake()->create('other.pdf', 60, 'application/pdf'),
            ])
            ->assertSessionHasErrors('provider_reference');
    }

    public function test_office_payment_screens_enforce_role_access(): void
    {
        $this->signedInAs($this->makeUser(Role::MwekaHazina))->get('/office/invoices')->assertOk();
        $this->signedInAs($this->makeUser(Role::MwekaHazina))->get('/office/payment-submissions')->assertOk();
        $this->signedInAs($this->makeUser(Role::Katibu))->get('/office/invoices')->assertOk();
        $this->signedInAs($this->makeUser(Role::KatibuMsaidizi))->get('/office/invoices')->assertForbidden();
        $this->signedInAs($this->makeUser(Role::Promoter))->get('/office/invoices')->assertForbidden();
    }
}
