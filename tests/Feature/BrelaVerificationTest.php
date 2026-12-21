<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\MemberProfile;
use App\Models\PromotionOrganisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrelaVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_profile_brela_verification_and_duplicate_detection(): void
    {
        $promoter1 = User::factory()->create(['name' => 'Promoter One', 'role' => Role::Promoter]);
        $promoter2 = User::factory()->create(['name' => 'Promoter Two', 'role' => Role::Promoter]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);

        $p1 = MemberProfile::forUser($promoter1);
        $p1->update(['brela_number' => '541570', 'brela_entity_type' => 'business_name']);

        $p2 = MemberProfile::forUser($promoter2);
        $p2->update(['brela_number' => '541570', 'brela_entity_type' => 'business_name']);

        // ONB-13: Duplicate BRELA detection finds the other applicant
        $dups = $p1->duplicateBrelaMatches();
        $this->assertCount(1, $dups);
        $this->assertEquals($promoter2->id, $dups->first()->user_id);

        // Marking BRELA verified stamps reviewer & logs audit entry
        $p1->markBrelaVerified($katibu);
        $this->assertNotNull($p1->fresh()->brela_verified_at);
        $this->assertEquals($katibu->id, $p1->fresh()->brela_verified_by);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'brela_verified',
            'user_id' => $katibu->id,
        ]);
    }

    public function test_updating_organisation_brela_clears_brela_verification_stamp(): void
    {
        $promoter = User::factory()->create(['role' => Role::Promoter]);
        $katibu = User::factory()->create(['role' => Role::Katibu]);

        $org = new PromotionOrganisation([
            'name' => 'Worth Career Sports Promotion',
            'founder_name' => 'Chairman Sample',
            'brela_number' => '541570',
            'brela_entity_type' => 'business_name',
        ]);
        $org->user_id = $promoter->id;
        $org->save();

        $org->markBrelaVerified($katibu);
        $org->approve($katibu);
        $this->assertNotNull($org->fresh()->brela_verified_at);

        // Changing BRELA number resets approval AND clears BRELA verification stamp
        $org->update(['brela_number' => '999888']);
        $this->assertEquals('pending', $org->fresh()->status);
        $this->assertNull($org->fresh()->brela_verified_at);
    }
}
