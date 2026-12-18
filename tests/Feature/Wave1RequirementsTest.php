<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\DocumentType;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MemberDocument;
use App\Models\MemberProfile;
use App\Models\PromotionOrganisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Wave1RequirementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_line_invoice_splits_totals_by_receiver_like_srs_worked_example(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter]);

        // SRS §8.2 worked example: 2 small fights + 1 main card + 3 boxers' levies + 3 BMT permits = 580,000 TZS
        $invoice = Invoice::issueMultiLine($promoter, [
            ['description' => 'TAPBPA Small Fight Permit', 'quantity' => 2, 'unit_amount' => 50000, 'receiver' => 'tapbpa'],
            ['description' => 'TAPBPA Big Fight Permit (Main Card)', 'quantity' => 1, 'unit_amount' => 150000, 'receiver' => 'tapbpa'],
            ['description' => "Boxers' Levy (2 boxers x 5,000)", 'quantity' => 3, 'unit_amount' => 10000, 'receiver' => 'boxers_association'],
            ['description' => 'BMT Fight Permit', 'quantity' => 3, 'unit_amount' => 100000, 'receiver' => 'bmt'],
        ], 'Dar Fight Night');

        $this->assertEquals(580000, $invoice->amount);
        $this->assertCount(4, $invoice->lines);

        $breakdown = $invoice->receiverBreakdown();
        $this->assertEquals(250000, $breakdown['tapbpa']);
        $this->assertEquals(30000, $breakdown['boxers_association']);
        $this->assertEquals(300000, $breakdown['bmt']);
    }

    public function test_pub_09_public_members_page_does_not_expose_verified_members_list(): void
    {
        $user = User::factory()->create([
            'name' => 'Secret Promoter Alpha',
            'phone' => '+255712999888',
            'role' => Role::Promoter,
        ]);

        $profile = MemberProfile::forUser($user);
        $profile->status = MemberStatus::Active;
        $profile->region = 'Dar es Salaam';
        $profile->save();

        // PUB-09 & BR-15: Public /members must NEVER list verified members or their phone numbers.
        $this->get('https://tapbpa.co.tz/members')
            ->assertOk()
            ->assertDontSee('Secret Promoter Alpha')
            ->assertDontSee('+255712999888');
    }

    public function test_org_07_updating_brela_on_approved_organisation_triggers_reapproval(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);

        $org = new PromotionOrganisation([
            'name' => 'Keko Fight Promotions',
            'founder_name' => 'Juma Bakari',
            'brela_number' => 'BRELA-1001',
            'bmt_number' => 'BMT-2001',
        ]);
        $org->user_id = $promoter->id;
        $org->save();

        $this->assertEquals('pending', $org->status);

        $org->approve($katibu, 'Verified with BRELA');
        $this->assertEquals('approved', $org->fresh()->status);

        // Promoter updates BRELA number -> must automatically reset to pending for re-approval!
        $org->update(['brela_number' => 'BRELA-9999']);
        $this->assertEquals('pending', $org->fresh()->status);
        $this->assertNull($org->fresh()->approved_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'org_reapproval_required']);
    }

    public function test_doc_06_official_viewing_member_document_writes_audit_log(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('docs/test.pdf', '%PDF-1.4 sample');

        $member = User::factory()->create(['role' => Role::Promoter]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);
        $docType = new DocumentType([
            'name_sw' => 'Cheti cha BMT',
            'name_en' => 'BMT Certificate',
            'applies_to' => 'both',
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $docType->code = 'bmt_cert';
        $docType->save();

        $doc = new MemberDocument([
            'document_type_id' => $docType->id,
            'path' => 'docs/test.pdf',
            'original_name' => 'bmt.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 15,
        ]);
        $doc->user_id = $member->id;
        $doc->save();

        $this->actingAs($katibu)
            ->get(route('documents.show', $doc))
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_viewed',
            'user_id' => $katibu->id,
        ]);
    }
}
