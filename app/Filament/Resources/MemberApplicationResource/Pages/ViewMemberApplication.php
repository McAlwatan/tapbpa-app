<?php

namespace App\Filament\Resources\MemberApplicationResource\Pages;

use App\Enums\MemberStatus;
use App\Filament\Resources\MemberApplicationResource;
use App\Models\DocumentType;
use App\Models\MemberDocument;
use App\Models\MemberProfile;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/** Single-page application review screen with documents checklist, history, and decision actions. */
class ViewMemberApplication extends ViewRecord
{
    protected static string $resource = MemberApplicationResource::class;

    protected string $view = 'filament.applications.review-details';

    public function getTitle(): string
    {
        /** @var MemberProfile $profile */
        $profile = $this->getRecord();

        return $profile->user?->name ?? __('portal.review.single');
    }

    protected function getViewData(): array
    {
        /** @var MemberProfile $profile */
        $profile = $this->getRecord()->loadMissing(['user', 'reviewer']);

        $types = DocumentType::forRole($profile->user->role)->get();
        $uploads = MemberDocument::where('user_id', $profile->user_id)
            ->get()
            ->keyBy('document_type_id');

        return [
            Action::make('markBrelaVerified')
                ->label('Mark BRELA Verified')
                ->color('info')
                ->visible(fn (): bool => (auth()->user()?->role->canViewApplications() ?? false) && filled($this->record->brela_number) && blank($this->record->brela_verified_at))
                ->requiresConfirmation()
                ->action(fn () => $this->record->markBrelaVerified(auth()->user())),
            'profile' => $profile,
            'documentTypes' => $types,
            'uploads' => $uploads,
            'history' => $profile->decisionHistory(),
        ];
    }

    protected function getHeaderActions(): array
    {
        $canDecide = fn (): bool => auth()->user()?->role->canReviewApplications() ?? false;
        $isReviewable = fn (): bool => in_array(
            $this->getRecord()->status,
            [MemberStatus::Submitted, MemberStatus::NeedsCorrection],
            true,
        );

        return [
            Action::make('confirm_existing_register')
                ->label(fn (): string => app()->getLocale() === 'en' ? 'Confirm Existing Member → Treasurer' : 'Thibitisha Mwanachama wa Zamani → Mweka Hazina')
                ->icon('heroicon-o-identification')
                ->color('info')
                ->visible(fn (): bool => $canDecide() && $isReviewable() && (bool) $this->getRecord()->is_existing_member)
                ->requiresConfirmation()
                ->modalHeading(app()->getLocale() === 'en' ? 'Confirm on Old TAPBPA Register (Step 1 of 2)' : 'Thibitisha kwenye Rejista ya Zamani (Hatua 1 kati ya 2)')
                ->modalDescription(app()->getLocale() === 'en'
                    ? 'Confirm this applicant is an existing TAPBPA member. No 280,000 TZS invoice will be issued; it will be sent to Mweka Hazina to confirm prior payment and activate the account.'
                    : 'Thibitisha mwombaji huyu ni mwanachama wa zamani wa TAPBPA. Hatatozwa TZS 280,000; ombi litatumwa kwa Mweka Hazina kuthibitisha malipo ya awali na kuwasha akaunti.')
                ->form([
                    Textarea::make('note')
                        ->label(app()->getLocale() === 'en' ? 'Register verification note' : 'Maelezo ya uthibitisho wa rejista')
                        ->required()
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()->role->canReviewApplications(), 403);
                    /** @var MemberProfile $profile */
                    $profile = $this->getRecord();
                    $profile->confirmExistingRegister(auth()->user(), $data['note'] ?? null);

                    Notification::make()
                        ->title(app()->getLocale() === 'en' ? 'Confirmed on register & sent to Mweka Hazina' : 'Imethibitishwa na kutumwa kwa Mweka Hazina')
                        ->success()
                        ->send();
                }),

            Action::make('approve')
                ->label(__('portal.review.approve'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $canDecide() && $isReviewable())
                ->requiresConfirmation()
                ->modalHeading(__('portal.review.approve_heading'))
                ->modalDescription(__('portal.review.approve_desc'))
                ->form([
                    Textarea::make('note')
                        ->label(__('portal.review.optional_note'))
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()->role->canReviewApplications(), 403);
                    /** @var MemberProfile $profile */
                    $profile = $this->getRecord();
                    $profile->approve(auth()->user(), $data['note'] ?? null);

                    Notification::make()
                        ->title(__('portal.review.approved_toast'))
                        ->success()
                        ->send();
                }),

            Action::make('request_correction')
                ->label(__('portal.review.request_correction'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->visible(fn (): bool => $canDecide() && $isReviewable())
                ->modalHeading(__('portal.review.correction_heading'))
                ->form([
                    Textarea::make('note')
                        ->label(__('portal.review.correction_note'))
                        ->required()
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()->role->canReviewApplications(), 403);
                    /** @var MemberProfile $profile */
                    $profile = $this->getRecord();
                    $profile->requestCorrection(auth()->user(), $data['note']);

                    Notification::make()
                        ->title(__('portal.review.correction_toast'))
                        ->warning()
                        ->send();
                }),

            Action::make('reject')
                ->label(__('portal.review.reject'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $canDecide() && $isReviewable())
                ->modalHeading(__('portal.review.reject_heading'))
                ->form([
                    Textarea::make('note')
                        ->label(__('portal.review.reject_reason'))
                        ->required()
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()->role->canReviewApplications(), 403);
                    /** @var MemberProfile $profile */
                    $profile = $this->getRecord();
                    $profile->reject(auth()->user(), $data['note']);

                    Notification::make()
                        ->title(__('portal.review.rejected_toast'))
                        ->danger()
                        ->send();
                }),
        ];
    }
}
