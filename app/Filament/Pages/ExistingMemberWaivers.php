<?php

namespace App\Filament\Pages;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\MemberProfile;
use App\Support\FinancialYear;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * Option A — Step 2 Queue for Mweka Hazina:
 * Existing TAPBPA members already confirmed on the official register by Katibu Mkuu / Mwenyekiti
 * await Treasurer sign-off to waive the 280,000 TZS registration fee and activate their account.
 */
class ExistingMemberWaivers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 27;

    protected string $view = 'filament.pages.existing-member-waivers';

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, [
            Role::MwekaHazina,
            Role::Mwenyekiti,
            Role::Katibu,
        ], true);
    }

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Finance' : 'Fedha';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Existing Member Waivers' : 'Wanachama wa Zamani (280k)';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = MemberProfile::where('status', MemberStatus::AwaitingTreasurerWaiver->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getTitle(): string
    {
        return app()->getLocale() === 'en'
            ? 'Existing Member Registration Waivers (280,000 TZS)'
            : 'Uthibitisho wa Wanachama wa Zamani (Msamaha wa TZS 280,000)';
    }

    public function table(Table $table): Table
    {
        $fy = FinancialYear::forDate();
        $canWaive = fn (): bool => in_array(auth()->user()?->role, [Role::MwekaHazina], true);

        return $table
            ->query(
                MemberProfile::query()
                    ->with('user:id,name,phone,role')
                    ->where('status', MemberStatus::AwaitingTreasurerWaiver->value)
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label(app()->getLocale() === 'en' ? 'Member' : 'Mwanachama')
                    ->searchable(),
                TextColumn::make('user.role')
                    ->label(app()->getLocale() === 'en' ? 'Category' : 'Aina')
                    ->formatStateUsing(fn ($state) => $state instanceof Role ? $state->label() : (string) $state)
                    ->badge(),
                TextColumn::make('legacy_member_number')
                    ->label(app()->getLocale() === 'en' ? 'Old Ref / No.' : 'Namba ya Zamani')
                    ->placeholder('—'),
                TextColumn::make('legacy_joined_year')
                    ->label(app()->getLocale() === 'en' ? 'Year Joined' : 'Mwaka')
                    ->placeholder('—'),
                TextColumn::make('review_note')
                    ->label(app()->getLocale() === 'en' ? 'Secretary / Chair Note' : 'Maelezo ya Katibu / Mwenyekiti')
                    ->limit(50),
            ])
            ->recordActions([
                Action::make('waive_and_activate')
                    ->label(app()->getLocale() === 'en' ? 'Confirm & Waive 280k' : 'Thibitisha & Samehe 280k')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible($canWaive)
                    ->modalHeading(app()->getLocale() === 'en' ? 'Confirm Prior Payment & Activate Member' : 'Thibitisha Malipo ya Awali na Uwashe Akaunti')
                    ->modalDescription(app()->getLocale() === 'en'
                        ? "This waives the 280,000 TZS registration fee and activates the member immediately. Choose below whether their {$fy} annual fee (130,000 TZS: 30k TAPBPA + 100k BMT) was already paid offline."
                        : "Hatua hii inasamehe ada ya usajili ya TZS 280,000 na kuwasha akaunti mara moja. Chagua kama ada ya mwaka {$fy} (TZS 130,000: 30k TAPBPA + 100k BMT) tayari ililipwa.")
                    ->form([
                        Textarea::make('note')
                            ->label(app()->getLocale() === 'en' ? 'Treasurer verification note (required)' : 'Maelezo ya Mweka Hazina (lazima)')
                            ->required()
                            ->rows(2)
                            ->maxLength(500),
                        Toggle::make('annual_paid_offline')
                            ->label(app()->getLocale() === 'en'
                                ? "Already paid {$fy} annual fee (130,000 TZS) offline"
                                : "Tayari amelipa ada ya mwaka {$fy} (TZS 130,000) nje ya mfumo")
                            ->default(false),
                    ])
                    ->action(function (MemberProfile $record, array $data): void {
                        abort_unless(in_array(auth()->user()?->role, [Role::MwekaHazina], true), 403);
                        $issued = $record->waiveRegistrationAndActivate(
                            auth()->user(),
                            $data['note'],
                            (bool) ($data['annual_paid_offline'] ?? false),
                        );

                        Notification::make()
                            ->title($issued
                                ? (app()->getLocale() === 'en' ? "Activated! Issued {$issued->reference} (130,000 TZS annual fee)." : "Imewashwa! Ankara {$issued->reference} (TZS 130,000) imetolewa.")
                                : (app()->getLocale() === 'en' ? 'Activated! Registration waived & annual fee marked covered.' : 'Imewashwa! Usajili umesamehewa na ada ya mwaka imethibitishwa.'))
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading(app()->getLocale() === 'en' ? 'No pending existing-member waivers' : 'Hakuna maombi ya wanachama wa zamani yanayosubiri');
    }
}
