<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\MemberProfile;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsitePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_website_pages_render_successfully(): void
    {
        $event = Event::create([
            'title' => 'Dar Fight Night',
            'bout_headline' => 'Main Event Title Bout',
            'event_date' => now()->addDays(15),
            'venue' => 'Next Door Arena',
            'city' => 'Dar es Salaam',
            'status' => 'upcoming',
            'is_featured' => true,
            'is_published' => true,
        ]);

        $post = NewsPost::create([
            'title' => 'TAPBPA Launches Portal',
            'category' => 'announcement',
            'body' => 'Official announcement body text.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        GalleryItem::create([
            'title' => 'Ring Night Photo',
            'category' => 'fights',
            'image_path' => 'images/hero-ring.jpg',
            'is_published' => true,
        ]);

        $this->get('https://tapbpa.co.tz/')->assertOk()->assertSee('Dar Fight Night')->assertSee('TAPBPA Launches Portal');
        $this->get('https://dev.tapbpa.co.tz/')->assertOk()->assertSee('Ngumi za kulipwa,');
        $this->get('/about')->assertOk()->assertSee('NSC 12961');
        $this->get('/members')->assertOk();
        $this->get('/events')->assertOk()->assertSee('Dar Fight Night');
        $this->get('/events/'.$event->slug)->assertOk()->assertSee('Main Event Title Bout');
        $this->get('/news')->assertOk()->assertSee('TAPBPA Launches Portal');
        $this->get('/news/'.$post->slug)->assertOk()->assertSee('Official announcement body text.');
        $this->get('/gallery')->assertOk()->assertSee('Ring Night Photo');
        $this->get('/contact')->assertOk()->assertSee('Ngomati Street');
        $this->get('/admin')->assertRedirect('/office');
    }

    public function test_members_directory_never_exposes_phone_numbers(): void
    {
        $user = User::factory()->create([
            'name' => 'Promoter Alpha',
            'phone' => '+255712999888',
            'role' => Role::Promoter,
        ]);

        $profile = MemberProfile::forUser($user);
        $profile->status = MemberStatus::Active;
        $profile->region = 'Dar es Salaam';
        $profile->save();

        $response = $this->get('/members');
        $response->assertOk()
            ->assertDontSee('Promoter Alpha')
            ->assertDontSee('+255712999888')
            ->assertDontSee('712999888');
    }

    public function test_contact_form_stores_message(): void
    {
        $this->post('/contact', [
            'name' => 'Juma Hassan',
            'phone' => '+255712000111',
            'email' => 'juma@example.com',
            'subject' => 'Fight Permit Inquiry',
            'message' => 'Hello TAPBPA, I would like information about upcoming fight permits.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Juma Hassan',
            'subject' => 'Fight Permit Inquiry',
        ]);
        $this->assertEquals(1, ContactMessage::count());
    }
}
