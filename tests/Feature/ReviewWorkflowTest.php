<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Filament\Resources\MemberApplicationResource\Pages\ViewMemberApplication;
use App\Models\ActivityLog;
use App\Models\DocumentType;
use App\Models\MemberDocument;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\SignsIn;
use Tests\TestCase;

class ReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private static int $n = 0;

    private function makeUser(Role $role): User
    {
        self::$n++;

        return User::create([
            'name' => 'User ' . self::$n,
            'phone' => '071' . str_pad((string) self::$n, 7, '0', STR_PAD_LEFT),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function submittedPromoter(): array
    {
        Storage::fake('local');

        $user = $this->makeUser(Role::Promoter);
        $profile = MemberProfile::forUser($user);
        $profile->update([
            'region' => 'Dar es Salaam',
            'brela_number' => 'BRELA-2026-01',
            'bmt_number' => 'BMT-55',
            'status' => MemberStatus::Submitted,
            'submitted_at' => now(),
        ]);

        foreach (DocumentType::forRole(Role::Promoter)->get() as $type) {
            Storage::disk('local')->put("member-docs/{$user->id}/{$type->code}.pdf", '%PDF-1.4');
            MemberDocument::create([
                'user_id' => $user->id,
                'document_type_id' => $type->id,
                'path' => "member-docs/{$user->id}/{$type->code}.pdf",
                'original_name' => "{$type->code}.pdf",
                'mime_type' => 'application/pdf',
                'size' => 8,
            ]);
        }

        return [$user, $profile->fresh()];
    }

    public function test_only_reviewing_officials_can_open_the_applications_queue(): void
    {
        $this->signedInAs($this->makeUser(Role::Mwenyekiti))->get('/office/member-applications')->assertOk();
        $this->signedInAs($this->makeUser(Role::Katibu))->get('/office/member-applications')->assertOk();
        $this->signedInAs($this->makeUser(Role::KatibuMsaidizi))->get('/office/member-applications')->assertOk();
        $this->signedInAs($this->makeUser(Role::MwekaHazina))->get('/office/member-applications')->assertForbidden();
        $this->signedInAs($this->makeUser(Role::Promoter))->get('/office/member-applications')->assertForbidden();
    }

    public function test_review_screen_shows_applicant_details_and_documents(): void
    {
        [, $profile] = $this->submittedPromoter();
        $katibu = $this->makeUser(Role::Katibu);

        $this->signedInAs($katibu)
            ->get('/office/member-applications/' . $profile->id)
            ->assertOk()
            ->assertSee('BRELA-2026-01')
            ->assertSee('Dar es Salaam')
            ->assertSee('bmt_certificate.pdf');
    }

    public function test_katibu_msaidizi_can_view_but_cannot_see_decision_actions(): void
    {
        [, $profile] = $this->submittedPromoter();
        $assistant = $this->makeUser(Role::KatibuMsaidizi);

        $this->signedInAs($assistant);

        Livewire::test(ViewMemberApplication::class, ['record' => $profile->id])
            ->assertActionHidden('approve')
            ->assertActionHidden('request_correction')
            ->assertActionHidden('reject');
    }

    public function test_full_cycle_send_back_resubmit_and_approve(): void
    {
        [$applicant, $profile] = $this->submittedPromoter();
        $katibu = $this->makeUser(Role::Katibu);

        // 1. Katibu sends back for correction with a note.
        $this->signedInAs($katibu);
        Livewire::test(ViewMemberApplication::class, ['record' => $profile->id])
            ->callAction('request_correction', ['note' => 'Pakia cheti kipya cha BMT.'])
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertSame(MemberStatus::NeedsCorrection, $profile->status);
        $this->assertSame('Pakia cheti kipya cha BMT.', $profile->review_note);
        $this->assertSame($katibu->id, $profile->reviewed_by);
        $this->assertTrue(ActivityLog::where('action', 'application_needs_correction')->where('subject_id', $profile->id)->exists());

        // 2. Applicant sees the note on /onboarding and resubmits.
        $this->signedInAs($applicant)
            ->get('/onboarding')
            ->assertOk()
            ->assertSee('Pakia cheti kipya cha BMT.');

        $this->signedInAs($applicant)
            ->post('/onboarding', [
                'region' => 'Dar es Salaam',
                'brela_number' => 'BRELA-2026-01',
                'bmt_number' => 'BMT-55-UPDATED',
                'action' => 'submit',
            ])
            ->assertRedirect(route('onboarding'));

        $this->assertSame(MemberStatus::Submitted, $profile->fresh()->status);

        // 3. Mwenyekiti approves the resubmitted application.
        $mwenyekiti = $this->makeUser(Role::Mwenyekiti);
        $this->signedInAs($mwenyekiti);
        Livewire::test(ViewMemberApplication::class, ['record' => $profile->id])
            ->callAction('approve', ['note' => 'Nyaraka zimekamilika.'])
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertSame(MemberStatus::Approved, $profile->status);
        $this->assertNotNull($profile->approved_at);
        $this->assertSame($mwenyekiti->id, $profile->reviewed_by);
        $this->assertTrue(ActivityLog::where('action', 'application_approved')->where('subject_id', $profile->id)->exists());

        // Full history preserved on the profile.
        $this->assertGreaterThanOrEqual(2, $profile->decisionHistory()->count());
    }

    public function test_katibu_can_reject_with_reason_and_applicant_sees_it(): void
    {
        [$applicant, $profile] = $this->submittedPromoter();
        $katibu = $this->makeUser(Role::Katibu);

        $this->signedInAs($katibu);
        Livewire::test(ViewMemberApplication::class, ['record' => $profile->id])
            ->callAction('reject', ['note' => 'Namba ya BRELA haijathibitika.'])
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertSame(MemberStatus::Rejected, $profile->status);
        $this->assertTrue(ActivityLog::where('action', 'application_rejected')->where('subject_id', $profile->id)->exists());

        $this->signedInAs($applicant)
            ->get('/onboarding')
            ->assertOk()
            ->assertSee('Namba ya BRELA haijathibitika.');
    }
}
