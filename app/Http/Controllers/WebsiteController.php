<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\FeeType;
use App\Models\GalleryItem;
use App\Models\MemberProfile;
use App\Models\NewsPost;
use App\Models\PublicProfile;
use App\Models\Setting;
use App\Support\Home;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    private function shared(): array
    {
        return [
            'dashboardUrl' => auth()->check() ? Home::for(auth()->user()) : null,
            'bankName' => Schema::hasTable('settings') ? (Setting::where('key', 'bank_name')->value('value') ?: 'CRDB Bank') : 'CRDB Bank',
            'bankAccountName' => Schema::hasTable('settings') ? (Setting::where('key', 'bank_account_name')->value('value') ?: 'TAPBPA') : 'TAPBPA',
            'bankAccountNumber' => Schema::hasTable('settings') ? (Setting::where('key', 'bank_account_number')->value('value') ?: '0150762188000') : '0150762188000',
        ];
    }

    public function home(Request $request): View
    {
        $fees = Schema::hasTable('fee_types')
            ? FeeType::where('is_active', true)->whereNotNull('amount')->orderBy('id')->get()
            : collect();

        // Keep dev.tapbpa.co.tz serving the dedicated system/portal landing page,
        // while tapbpa.co.tz and www.tapbpa.co.tz serve the full multi-page public website.
        if (strtolower($request->getHost()) === 'dev.tapbpa.co.tz') {
            return view('landing', array_merge($this->shared(), [
                'fees' => $fees,
                'registrationFee' => $fees->firstWhere('code', 'registration')?->amount,
            ]));
        }

        $featuredEvent = Schema::hasTable('events')
            ? (Event::published()->where('is_featured', true)->orderBy('event_date')->first()
                ?? Event::published()->upcoming()->first())
            : null;

        $upcomingEvents = Schema::hasTable('events')
            ? Event::published()->upcoming()->take(3)->get()
            : collect();

        $latestNews = Schema::hasTable('news_posts')
            ? NewsPost::published()->take(3)->get()
            : collect();

        $galleryPreview = Schema::hasTable('gallery_items')
            ? GalleryItem::published()->take(4)->get()
            : collect();

        $chairman = Schema::hasTable('public_profiles')
            ? (PublicProfile::where('is_published', true)
                ->where('group_type', 'current_leader')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first())
            : null;

        return view('website.home', array_merge($this->shared(), [
            'fees' => $fees,
            'registrationFee' => $fees->firstWhere('code', 'registration')?->amount,
            'featuredEvent' => $featuredEvent,
            'upcomingEvents' => $upcomingEvents,
            'latestNews' => $latestNews,
            'galleryPreview' => $galleryPreview,
            'chairman' => $chairman,
        ]));
    }

    public function about(): View
    {
        $fees = Schema::hasTable('fee_types')
            ? FeeType::where('is_active', true)->whereNotNull('amount')->orderBy('id')->get()
            : collect();

        return view('website.about', array_merge($this->shared(), [
            'fees' => $fees,
        ]));
    }

    public function members(): View
    {
        // PUB-09 & BR-15: Verified members directory is strictly inside the signed-in portal.
        return view('website.members', $this->shared());
    }

    public function events(): View
    {
        $featuredEvent = Schema::hasTable('events')
            ? (Event::published()->where('is_featured', true)->orderBy('event_date')->first()
                ?? Event::published()->upcoming()->first())
            : null;

        $upcoming = Schema::hasTable('events')
            ? Event::published()->upcoming()->get()
            : collect();

        $past = Schema::hasTable('events')
            ? Event::published()->past()->get()
            : collect();

        return view('website.events', array_merge($this->shared(), [
            'featuredEvent' => $featuredEvent,
            'upcomingEvents' => $upcoming,
            'pastEvents' => $past,
        ]));
    }

    public function eventShow(Event $event): View
    {
        abort_unless($event->is_published, 404);

        $related = Event::published()
            ->where('id', '!=', $event->id)
            ->orderByDesc('event_date')
            ->take(3)
            ->get();

        return view('website.event-show', array_merge($this->shared(), [
            'event' => $event,
            'relatedEvents' => $related,
        ]));
    }

    public function news(Request $request): View
    {
        $category = $request->query('category', 'all');

        $posts = Schema::hasTable('news_posts')
            ? NewsPost::published()
                ->when($category !== 'all', fn ($q) => $q->where('category', $category))
                ->get()
            : collect();

        return view('website.news', array_merge($this->shared(), [
            'posts' => $posts,
            'activeCategory' => $category,
        ]));
    }

    public function newsShow(NewsPost $newsPost): View
    {
        abort_unless($newsPost->is_published, 404);

        $related = NewsPost::published()
            ->where('id', '!=', $newsPost->id)
            ->take(3)
            ->get();

        return view('website.news-show', array_merge($this->shared(), [
            'post' => $newsPost,
            'relatedPosts' => $related,
        ]));
    }

    public function gallery(Request $request): View
    {
        $category = $request->query('category', 'all');

        $items = Schema::hasTable('gallery_items')
            ? GalleryItem::published()
                ->when($category !== 'all', fn ($q) => $q->where('category', $category))
                ->get()
            : collect();

        return view('website.gallery', array_merge($this->shared(), [
            'items' => $items,
            'activeCategory' => $category,
        ]));
    }

    public function contact(): View
    {
        return view('website.contact', $this->shared());
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        ContactMessage::create($data);

        $msg = app()->getLocale() === 'en'
            ? 'Thank you. Your message has been received by the TAPBPA Secretariat.'
            : 'Asante. Ujumbe wako umepokelewa na Ofisi ya Katibu Mkuu wa TAPBPA.';

        return back()->with('contact_sent', $msg);
    }
}
