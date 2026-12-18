<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\PublicProfile;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Support\Home;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SupportController extends Controller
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

    public function donate(): View
    {
        $donors = Schema::hasTable('donations')
            ? Donation::where('status', 'confirmed')
                ->where('is_anonymous', false)
                ->where('is_visible_public', true)
                ->latest('confirmed_at')
                ->take(24)
                ->get()
            : collect();

        return view('website.donate', array_merge($this->shared(), ['donors' => $donors]));
    }

    public function storeDonation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'donor_name' => ['nullable', 'string', 'max:140'],
            'is_anonymous' => ['nullable', 'boolean'],
            'show_amount_publicly' => ['nullable', 'boolean'],
            'phone' => ['nullable', 'string', 'max:40'],
            'amount' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $donation = Donation::create([
            'donor_name' => $data['donor_name'] ?? null,
            'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
            'show_amount_publicly' => (bool) ($data['show_amount_publicly'] ?? false),
            'phone' => $data['phone'] ?? null,
            'amount' => $data['amount'],
            'message' => $data['message'] ?? null,
            'status' => 'pending_payment',
        ]);

        return redirect()->route('site.donate.track', $donation->tracking_token);
    }

    public function trackDonation(string $token): View
    {
        $donation = Donation::where('tracking_token', $token)->firstOrFail();

        return view('website.donate-track', array_merge($this->shared(), ['donation' => $donation]));
    }

    public function submitDonationSlip(Request $request, string $token): RedirectResponse
    {
        $donation = Donation::where('tracking_token', $token)->firstOrFail();
        abort_if($donation->status === 'confirmed', 403);

        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:120'],
            'slip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $path = $donation->slip_path;
        if ($request->hasFile('slip')) {
            $path = $request->file('slip')->store('donation-slips', 'local');
        }

        $donation->update([
            'payment_reference' => $data['payment_reference'],
            'slip_path' => $path,
            'status' => 'pending_confirmation',
            'rejection_reason' => null,
        ]);

        return back()->with('slip_saved', app()->getLocale() === 'en'
            ? 'Payment proof submitted. The TAPBPA Treasurer will confirm it shortly.'
            : 'Uthibitisho wa malipo umetumwa. Mweka Hazina wa TAPBPA atauthibitisha hivi punde.');
    }

    public function sponsors(): View
    {
        $sponsors = Schema::hasTable('sponsors')
            ? Sponsor::where('payment_status', 'confirmed')
                ->where('approval_status', 'approved')
                ->orderBy('sort_order')
                ->latest('approved_at')
                ->get()
            : collect();

        $donors = Schema::hasTable('donations')
            ? Donation::where('status', 'confirmed')
                ->where('is_anonymous', false)
                ->where('is_visible_public', true)
                ->latest('confirmed_at')
                ->take(18)
                ->get()
            : collect();

        return view('website.sponsors', array_merge($this->shared(), [
            'sponsors' => $sponsors,
            'donors' => $donors,
        ]));
    }

    public function storeSponsor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organization_name' => ['required', 'string', 'max:200'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            'message' => ['nullable', 'string', 'max:600'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ]);

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('sponsors', 'public')
            : null;

        $sponsor = Sponsor::create([
            'organization_name' => $data['organization_name'],
            'website_url' => $data['website_url'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'amount' => $data['amount'],
            'message' => $data['message'] ?? null,
            'logo_path' => $logoPath,
            'payment_status' => 'pending_payment',
            'approval_status' => 'pending',
        ]);

        return redirect()->route('site.sponsors.track', $sponsor->tracking_token);
    }

    public function trackSponsor(string $token): View
    {
        $sponsor = Sponsor::where('tracking_token', $token)->firstOrFail();

        return view('website.sponsor-track', array_merge($this->shared(), ['sponsor' => $sponsor]));
    }

    public function submitSponsorSlip(Request $request, string $token): RedirectResponse
    {
        $sponsor = Sponsor::where('tracking_token', $token)->firstOrFail();
        abort_if($sponsor->payment_status === 'confirmed', 403);

        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:120'],
            'slip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $path = $sponsor->slip_path;
        if ($request->hasFile('slip')) {
            $path = $request->file('slip')->store('sponsor-slips', 'local');
        }

        $sponsor->update([
            'payment_reference' => $data['payment_reference'],
            'slip_path' => $path,
            'payment_status' => 'pending_confirmation',
        ]);

        return back()->with('slip_saved', app()->getLocale() === 'en'
            ? 'Sponsorship payment proof received. Once confirmed and approved, your brand will appear on the Sponsors page.'
            : 'Uthibitisho wa udhamini umepokelewa. Baada ya kuthibitishwa na kuidhinishwa, nembo yako itaonekana kwenye ukurasa wa Wadhamini.');
    }

    public function leadership(): View
    {
        $profiles = Schema::hasTable('public_profiles')
            ? PublicProfile::published()->get()->groupBy('group_type')
            : collect();

        return view('website.leadership', array_merge($this->shared(), [
            'groups' => $profiles,
        ]));
    }
}
