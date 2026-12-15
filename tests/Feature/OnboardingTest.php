<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\DocumentType;
use App\Models\MemberDocument;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SignsIn;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private static int $counter = 900;

    private function person(Role $role = Role::Promoter): User
    {
        self::$counter++;

        return User::create([
            'name' => 'Test ' . $role->value,
            'phone' => '07' . str_pad((string) self::$counter, 8, '0', STR_PAD_LEFT),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function docType(string $code): DocumentType
    {
        return DocumentType::where('code', $code)->firstOrFail();
    }

    private function pdf(string $name = 'doc.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    public function test_a_new_member_gets_a_profile_and_sees_the_onboarding_page(): void
    {
        $user = $this->person();

        $this->signedInAs($user)->get('/onboarding')->assertOk()->assertSee('Kamilisha usajili wako');

        $this->assertDatabaseHas('member_profiles', ['user_id' => $user->id, 'status' => 'onboarding']);
    }

    public function test_a_profile_is_created_once_and_belongs_to_the_member(): void
    {
        $user = $this->person();

        $first = MemberProfile::forUser($user);
        $second = MemberProfile::forUser($user);

        $this->assertSame($user->id, $first->user_id);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, MemberProfile::where('user_id', $user->id)->count());
        $this->assertSame(MemberStatus::Onboarding, $first->status);
    }

    public function test_office_staff_do_not_use_onboarding(): void
    {
        $this->signedInAs($this->person(Role::Katibu))->get('/onboarding')->assertRedirect('/office');
    }

    public function test_the_member_dashboard_is_closed_until_the_application_is_active(): void
    {
        $user = $this->person();

        $this->signedInAs($user)->get('/member')->assertRedirect(route('onboarding'));

        MemberProfile::forUser($user)->forceFill(['status' => MemberStatus::Active])->save();

        $this->signedInAs($user)->get('/member')->assertOk();
        $this->signedInAs($user)->get('/onboarding')->assertRedirect('/member');
    }

    public function test_details_can_be_saved_as_a_draft(): void
    {
        $user = $this->person();

        $this->signedInAs($user)->post('/onboarding', [
            'action' => 'save',
            'brela_number' => ' BRELA-123 ',
            'region' => 'Dar es Salaam',
            'bmt_number' => '',
        ])->assertRedirect(route('onboarding'))->assertSessionHas('saved');

        $profile = MemberProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('BRELA-123', $profile->brela_number);
        $this->assertSame('Dar es Salaam', $profile->region);
        $this->assertNull($profile->bmt_number);
        $this->assertSame(MemberStatus::Onboarding, $profile->status);
    }

    public function test_a_promoter_needs_two_documents_and_an_agent_needs_one(): void
    {
        $this->assertEqualsCanonicalizing(
            ['chama_mapromota', 'bmt_certificate'],
            DocumentType::forRole(Role::Promoter)->pluck('code')->all(),
        );
        $this->assertSame(['bmt_certificate'], DocumentType::forRole(Role::Agent)->pluck('code')->all());
    }

    public function test_a_document_is_stored_privately_and_replaced_by_a_new_upload(): void
    {
        Storage::fake('local');
        $user = $this->person();
        $type = $this->docType('bmt_certificate');

        $this->signedInAs($user)->post('/onboarding', ['action' => 'save', 'documents' => [$type->id => $this->pdf('first.pdf')]])
            ->assertRedirect(route('onboarding'));

        $first = MemberDocument::where('user_id', $user->id)->firstOrFail();
        Storage::disk('local')->assertExists($first->path);
        $this->assertSame('first.pdf', $first->original_name);

        $this->signedInAs($user)->post('/onboarding', ['action' => 'save', 'documents' => [$type->id => $this->pdf('second.pdf')]]);

        $this->assertSame(1, MemberDocument::where('user_id', $user->id)->count());
        $second = MemberDocument::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('second.pdf', $second->original_name);
        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertExists($second->path);
    }

    public function test_a_file_of_the_wrong_type_is_refused(): void
    {
        Storage::fake('local');
        $user = $this->person();
        $type = $this->docType('bmt_certificate');

        $this->signedInAs($user)->post('/onboarding', [
            'action' => 'save',
            'documents' => [$type->id => UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrors('documents.' . $type->id);

        $this->assertSame(0, MemberDocument::count());
    }

    public function test_an_incomplete_application_cannot_be_sent(): void
    {
        $user = $this->person();

        $this->signedInAs($user)->post('/onboarding', ['action' => 'submit', 'region' => 'Arusha'])
            ->assertRedirect(route('onboarding'))
            ->assertSessionHas('missing');

        $this->assertSame(MemberStatus::Onboarding, MemberProfile::where('user_id', $user->id)->firstOrFail()->status);
    }

    public function test_a_complete_application_is_sent_for_review_and_then_locked(): void
    {
        Storage::fake('local');
        $user = $this->person();

        $this->signedInAs($user)->post('/onboarding', [
            'action' => 'submit',
            'brela_number' => 'BRELA-999',
            'region' => 'Mwanza',
            'documents' => [
                $this->docType('chama_mapromota')->id => $this->pdf('mapromota.pdf'),
                $this->docType('bmt_certificate')->id => $this->pdf('bmt.pdf'),
            ],
        ])->assertRedirect(route('onboarding'))->assertSessionMissing('missing');

        $profile = MemberProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(MemberStatus::Submitted, $profile->status);
        $this->assertNotNull($profile->submitted_at);
        $this->assertTrue(ActivityLog::where('action', 'application_submitted')->where('user_id', $user->id)->exists());

        // After sending, the applicant can no longer change anything.
        $this->signedInAs($user)->post('/onboarding', ['action' => 'save', 'region' => 'Changed'])->assertForbidden();
        $this->assertSame('Mwanza', $profile->fresh()->region);
    }

    public function test_documents_can_only_be_opened_by_their_owner_and_the_reviewing_officials(): void
    {
        Storage::fake('local');
        $owner = $this->person();
        $type = $this->docType('bmt_certificate');

        $this->signedInAs($owner)->post('/onboarding', ['action' => 'save', 'documents' => [$type->id => $this->pdf('mine.pdf')]]);
        $document = MemberDocument::where('user_id', $owner->id)->firstOrFail();

        $this->signedInAs($owner)->get(route('documents.show', $document))->assertOk();
        $this->signedInAs($this->person(Role::Katibu))->get(route('documents.show', $document))->assertOk();
        $this->signedInAs($this->person(Role::Promoter))->get(route('documents.show', $document))->assertForbidden();
        $this->signedInAs($this->person(Role::MwekaHazina))->get(route('documents.show', $document))->assertForbidden();
    }

    public function test_the_applicant_sees_each_stage_of_the_process(): void
    {
        $user = $this->person();
        $profile = MemberProfile::forUser($user);

        foreach ([
            'submitted' => 'Maombi yako yamepokelewa',
            'needs_correction' => 'Tunahitaji marekebisho',
            'rejected' => 'Maombi hayakukubaliwa',
            'approved' => 'Maombi yameidhinishwa',
            'payment_pending' => 'Tunathibitisha malipo yako',
        ] as $status => $text) {
            $profile->forceFill(['status' => $status])->save();

            $this->signedInAs($user)->get('/onboarding')->assertOk()->assertSee($text);
        }
    }

    public function test_every_status_has_a_label_in_both_languages(): void
    {
        foreach (['sw', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach (MemberStatus::cases() as $status) {
                $this->assertNotSame('portal.status.' . $status->value, $status->label());
            }
        }
    }

    public function test_the_helper_command_changes_a_status_and_can_leave_a_note(): void
    {
        $user = $this->person();

        $this->artisan('tapbpa:set-status', ['phone' => $user->phone, 'status' => 'needs_correction', '--note' => 'Pakia picha iliyo wazi.'])
            ->assertSuccessful();

        $profile = MemberProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(MemberStatus::NeedsCorrection, $profile->status);
        $this->assertSame('Pakia picha iliyo wazi.', $profile->review_note);

        $this->artisan('tapbpa:set-status', ['phone' => $user->phone, 'status' => 'nonsense'])->assertFailed();
    }
}
