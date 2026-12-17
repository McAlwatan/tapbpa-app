<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SignsIn;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;
    use SignsIn;

    private static int $counter = 0;

    private function makeUser(Role $role, array $extra = []): User
    {
        self::$counter++;

        return User::create(array_merge([
            'name' => 'Test ' . $role->value,
            'phone' => '07' . str_pad((string) self::$counter, 8, '0', STR_PAD_LEFT),
            'password' => 'password123',
            'role' => $role,
        ], $extra));
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/office')->assertRedirect(route('login'));
        $this->get('/member')->assertRedirect(route('login'));
    }

    public function test_the_landing_page_opens_at_root_in_both_languages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ngumi za kulipwa,')
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee('280,000 TZS');

        app()->setLocale('en');
        $this->get('/')
            ->assertOk()
            ->assertSee('Professional boxing,')
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_signed_in_users_can_still_view_the_landing_page(): void
    {
        $this->signedInAs($this->makeUser(Role::Promoter))
            ->get('/')
            ->assertOk()
            ->assertSee('/onboarding');
    }

    public function test_the_login_and_register_pages_open_in_both_languages(): void
    {
        // Swahili is the default.
        $this->get('/login')->assertOk()->assertSee('Karibu tena');
        $this->get('/register')->assertOk();

        app()->setLocale('en');
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_the_language_switch_remembers_the_choice(): void
    {
        $this->get('/lang/en')->assertRedirect()->assertCookie('lang', 'en', false);
        $this->get('/lang/sw')->assertRedirect()->assertCookie('lang', 'sw', false);
        $this->get('/lang/fr')->assertNotFound();
    }

    public function test_office_staff_land_on_the_office_panel(): void
    {
        $user = $this->makeUser(Role::Mwenyekiti);

        $this->post('/login', ['phone' => $user->phone, 'password' => 'password123'])
            ->assertRedirect('/office');

        $this->assertAuthenticatedAs($user);
    }

    public function test_members_land_on_onboarding_and_any_phone_format_works(): void
    {
        $user = $this->makeUser(Role::Promoter, ['phone' => '0712345678']);

        $this->post('/login', ['phone' => '+255 712 345 678', 'password' => 'password123'])
            ->assertRedirect('/onboarding');

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $user = $this->makeUser(Role::Agent);

        $this->post('/login', ['phone' => $user->phone, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_a_deactivated_user_cannot_sign_in(): void
    {
        $user = $this->makeUser(Role::Katibu, ['is_active' => false]);

        $this->post('/login', ['phone' => $user->phone, 'password' => 'password123'])
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_each_role_can_only_open_its_own_panel(): void
    {
        $this->signedInAs($this->makeUser(Role::Promoter))->get('/office')->assertForbidden();
        $this->signedInAs($this->makeUser(Role::Agent))->get('/office')->assertForbidden();
        $this->signedInAs($this->makeUser(Role::Mwenyekiti))->get('/member')->assertForbidden();
        $this->signedInAs($this->makeUser(Role::MwekaHazina))->get('/member')->assertForbidden();
    }

    public function test_registration_only_creates_promoters_and_agents(): void
    {
        $this->post('/register', [
            'name' => 'Juma Mussa',
            'phone' => '0755 123 456',
            'type' => 'agent',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/onboarding');

        $user = User::where('phone', '+255755123456')->firstOrFail();
        $this->assertSame(Role::Agent, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_nobody_can_register_as_office_staff(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky Person',
            'phone' => '0766 123 456',
            'type' => 'mwenyekiti',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('type');

        $this->assertDatabaseMissing('users', ['phone' => '+255766123456']);
    }

    public function test_the_same_number_in_another_format_is_a_duplicate(): void
    {
        $this->makeUser(Role::Promoter, ['phone' => '0712345678']);

        $this->post('/register', [
            'name' => 'Another Person',
            'phone' => '+255 712 345 678',
            'type' => 'promoter',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('phone');
    }

    public function test_a_temporary_password_must_be_changed_before_anything_else(): void
    {
        $user = $this->makeUser(Role::Promoter, ['must_change_password' => true]);

        $this->signedInAs($user)->get('/member')->assertRedirect(route('password.change'));

        $this->signedInAs($user)->post('/password/change', [
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password'); // same as the temporary one

        $this->signedInAs($user)->post('/password/change', [
            'password' => 'my-own-secret-1',
            'password_confirmation' => 'my-own-secret-1',
        ])->assertRedirect('/onboarding');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_sign_ins_and_failures_are_written_to_the_activity_log(): void
    {
        $user = $this->makeUser(Role::Katibu);

        $this->post('/login', ['phone' => $user->phone, 'password' => 'nope']);
        $this->post('/login', ['phone' => $user->phone, 'password' => 'password123']);

        $this->assertTrue(ActivityLog::where('action', 'login_failed')->exists());
        $this->assertTrue(ActivityLog::where('action', 'login')->where('user_id', $user->id)->exists());
    }

    public function test_only_the_top_officials_can_open_the_activity_log(): void
    {
        $this->signedInAs($this->makeUser(Role::Mwenyekiti))->get('/office/activity-logs')->assertOk();
        $this->signedInAs($this->makeUser(Role::KatibuMsaidizi))->get('/office/activity-logs')->assertForbidden();
    }
}
