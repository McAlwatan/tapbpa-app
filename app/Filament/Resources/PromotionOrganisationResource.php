<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromotionOrganisationResource\Pages\ListPromotionOrganisations;
use App\Models\PromotionOrganisation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** M6 (ORG-03): Office review & approval queue for Promoters' organisations. */
class PromotionOrganisationResource extends Resource
{
    protected static ?string $model = PromotionOrganisation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 12;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Promotion Organisations' : 'Kampuni za Ukuzaji';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Promotion Organisation' : 'Kampuni ya Ukuzaji';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = PromotionOrganisation::where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewApplications() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Promoter')->searchable()->sortable(),
                TextColumn::make('founder_name')->label('Founder')->searchable(),
                TextColumn::make('brela_number')->label('BRELA')->copyable(),
                IconColumn::make('brela_verified_at')->label('BRELA OK')->boolean(),
                TextColumn::make('bmt_number')->label('BMT')->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'needs_correction' => 'warning',
                        'rejected' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('created_at')->date('d M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'needs_correction' => 'Needs Correction',
                    'rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                Action::make('openBrela')
                    ->label('Verify on BRELA ↗')
                    ->color('info')
                    ->url('https://ors.brela.go.tz/orsreg/searchbusinesspublic', shouldOpenInNewTab: true),
                Action::make('markBrelaVerified')
                    ->label('Mark BRELA Verified')
                    ->color('success')
                    ->visible(fn (PromotionOrganisation $record): bool => (auth()->user()?->role->canViewApplications() ?? false) && blank($record->brela_verified_at))
                    ->requiresConfirmation()
                    ->action(fn (PromotionOrganisation $record) => $record->markBrelaVerified(auth()->user())),
                Action::make('approve')
                    ->label(app()->getLocale() === 'en' ? 'Approve' : 'Idhinisha')
                    ->color('success')
                    ->visible(fn (PromotionOrganisation $record): bool => (auth()->user()?->role->canReviewApplications() ?? false) && $record->status !== 'approved')
                    ->requiresConfirmation()
                    ->action(fn (PromotionOrganisation $record) => $record->approve(auth()->user())),
                Action::make('requestCorrection')
                    ->label(app()->getLocale() === 'en' ? 'Request Correction' : 'Omba Marekebisho')
                    ->color('warning')
                    ->visible(fn (PromotionOrganisation $record): bool => (auth()->user()?->role->canReviewApplications() ?? false) && $record->status !== 'approved')
                    ->form([
                        Textarea::make('note')->label('Correction Note')->required()->rows(3),
                    ])
                    ->action(fn (PromotionOrganisation $record, array $data) => $record->requestCorrection(auth()->user(), $data['note'])),
                Action::make('reject')
                    ->label(app()->getLocale() === 'en' ? 'Reject' : 'Kataa')
                    ->color('danger')
                    ->visible(fn (PromotionOrganisation $record): bool => (auth()->user()?->role->canReviewApplications() ?? false) && $record->status !== 'rejected')
                    ->form([
                        Textarea::make('reason')->label('Rejection Reason')->required()->rows(3),
                    ])
                    ->action(fn (PromotionOrganisation $record, array $data) => $record->reject(auth()->user(), $data['reason'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotionOrganisations::route('/'),
        ];
    }
}
