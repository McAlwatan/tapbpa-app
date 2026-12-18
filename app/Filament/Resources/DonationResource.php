<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DonationResource\Pages\ListDonations;
use App\Models\Donation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DonationResource extends Resource
{
    protected static ?string $model = Donation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 34;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Donations' : 'Michango (Donations)';
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = Donation::where('status', 'pending_confirmation')->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function canViewAny(): bool
    {
        $role = auth()->user()?->role;

        return ($role?->canViewPayments() ?? false) || ($role?->canManageWebsite() ?? false);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->searchable()->sortable(),
                TextColumn::make('donor_name')
                    ->label('Donor')
                    ->formatStateUsing(fn ($state, Donation $record): string => $record->is_anonymous ? ($state ? $state . ' (Anonymous)' : 'Anonymous') : ($state ?: '—'))
                    ->searchable(),
                TextColumn::make('amount')->numeric()->suffix(' TZS')->sortable(),
                TextColumn::make('payment_reference')->label('Bank / Tx Ref')->placeholder('—')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'pending_confirmation' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('receipt_number')->label('Receipt')->placeholder('—'),
                IconColumn::make('is_visible_public')->label('Public')->boolean(),
                TextColumn::make('created_at')->date('d M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'pending_payment' => 'Pending Payment',
                    'pending_confirmation' => 'Waiting Confirmation',
                    'confirmed' => 'Confirmed',
                    'rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Confirm Payment')
                    ->color('success')
                    ->visible(fn (Donation $record): bool => (auth()->user()?->role->canVerifyPayments() ?? false) && $record->status !== 'confirmed')
                    ->requiresConfirmation()
                    ->action(fn (Donation $record) => $record->confirm(auth()->user())),
                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->visible(fn (Donation $record): bool => (auth()->user()?->role->canVerifyPayments() ?? false) && $record->status !== 'confirmed')
                    ->form([Textarea::make('reason')->required()->rows(2)])
                    ->action(fn (Donation $record, array $data) => $record->reject(auth()->user(), $data['reason'])),
                Action::make('togglePublic')
                    ->label(fn (Donation $record): string => $record->is_visible_public ? 'Hide Publicly' : 'Show Publicly')
                    ->visible(fn (): bool => auth()->user()?->role->canManageWebsite() ?? false)
                    ->action(fn (Donation $record) => $record->update(['is_visible_public' => ! $record->is_visible_public])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDonations::route('/'),
        ];
    }
}
