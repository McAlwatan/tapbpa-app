<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Boxer;
use App\Models\BoxerTrip;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Models\Remittance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage2CompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_boxer_trip_abroad_issues_printable_confirmation_and_enforces_ownership(): void
    {
        $agentA = User::factory()->create(['role' => Role::Agent, 'is_active' => true]);
        $agentB = User::factory()->create(['role' => Role::Agent, 'is_active' => true]);

        $boxer = new Boxer(['full_name' => 'Ibrahim Class', 'weight_class' => 'Lightweight']);
        $boxer->user_id = $agentA->id;
        $boxer->save();

        $trip = new BoxerTrip([
            'boxer_id' => $boxer->id,
            'destination_country' => 'United Kingdom',
            'destination_city' => 'London',
            'travel_date' => '2027-03-10',
        ]);
        $trip->user_id = $agentA->id;
        $trip->save();

        // Since boxer_abroad fee is not yet set, clearance confirms immediately with TRP-YYYY-XXXX
        $trip->requestClearance();
        $trip->refresh();

        $this->assertEquals('confirmed', $trip->status);
        $this->assertStringStartsWith('TRP-', (string) $trip->confirmation_number);

        // Agent A can print confirmation; Agent B is blocked (BOX-05)
        $this->actingAs($agentA)->get(route('trips.confirmation', $trip))->assertOk()->assertSee('Ibrahim Class');
        $this->actingAs($agentB)->get(route('trips.confirmation', $trip))->assertForbidden();
    }

    public function test_remittance_pass_on_report_and_csv_exports_reconcile_bmt_and_boxers_levy(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter]);
        $treasurer = User::factory()->create(['role' => Role::MwekaHazina]);

        $invoice = Invoice::issueMultiLine($promoter, [
            ['description' => 'TAPBPA Permit', 'quantity' => 1, 'unit_amount' => 150000, 'receiver' => 'tapbpa'],
            ['description' => 'BMT Permit', 'quantity' => 1, 'unit_amount' => 100000, 'receiver' => 'bmt'],
            ['description' => 'Boxers Levy', 'quantity' => 1, 'unit_amount' => 10000, 'receiver' => 'boxers_association'],
        ]);

        // Lock foreign USD SWIFT amount at 2500 TZS/USD (PAY-15)
        $invoice = $invoice->applyForeignUsd(2500.00);
        $this->assertEquals('104.00', (string) $invoice->amount_usd);

        $payment = PaymentSubmission::create([
            'invoice_id' => $invoice->id,
            'user_id' => $promoter->id,
            'channel' => 'manual',
            'provider_reference' => 'CRDB-REM-1',
            'amount' => 260000,
            'status' => 'pending',
        ]);
        $invoice->markPaid($payment, $treasurer);

        Remittance::create([
            'receiver' => 'bmt',
            'period_label' => 'Dec 2026',
            'amount' => 60000,
            'remitted_on' => '2026-12-19',
            'bank_reference' => 'CRDB-BMT-01',
            'recorded_by' => $treasurer->id,
        ]);

        $summary = Remittance::summaryByReceiver(true);
        $this->assertEquals(100000, $summary['bmt']['collected']);
        $this->assertEquals(60000, $summary['bmt']['remitted']);
        $this->assertEquals(40000, $summary['bmt']['balance']);
        $this->assertEquals(10000, $summary['boxers_association']['balance']);

        // Treasurer can download CSV exports; Promoter is forbidden (LST-04)
        $this->actingAs($treasurer)->get(route('reports.payments.csv'))->assertOk();
        $this->actingAs($treasurer)->get(route('reports.pass_on.csv'))->assertOk();
        $this->actingAs($promoter)->get(route('reports.pass_on.csv'))->assertForbidden();
    }
}
