<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SponsorResource\Pages\CreateSponsor;
use App\Filament\Resources\SponsorResource\Pages\EditSponsor;
use App\Filament\Resources\SponsorResource\Pages\ListSponsors;
use App\Models\Sponsor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SponsorResource extends Resource
{
    protected static ?string $model = Sponsor::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 35;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Sponsors' : 'Wadhamini (Sponsors)';
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Sponsor::where('approval_status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canViewAny(): bool
    {
        $role = auth()->user()?->role;

        return ($role?->canViewPayments() ?? false) || ($role?->canManageWebsite() ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('organization_name')->label('Sponsor Organisation')->required()->maxLength(200),
            TextInput::make('website_url')->label('Website URL')->url()->maxLength(255),
            TextInput::make('contact_phone')->label('Contact Phone (private)')->maxLength(40),
            TextInput::make('amount')->label('Sponsorship Amount (TZS)')->numeric()->required(),
            FileUpload::make('logo_path')->label('Sponsor Logo')->disk('public')->directory('sponsors')->image()->maxSize(4096),
            TextInput::make('sort_order')->label('Display Order')->numeric()->default(10),
            Select::make('payment_status')->options([
                'pending_payment' => 'Pending Payment',
                'pending_confirmation' => 'Waiting Confirmation',
                'confirmed' => 'Confirmed',
                'rejected' => 'Rejected',
            ])->default('confirmed'),
            Select::make('approval_status')->options([
                'pending' => 'Pending Approval',
                'approved' => 'Approved (Live)',
                'hidden' => 'Hidden',
                'rejected' => 'Rejected',
            ])->default('approved'),
            Toggle::make('show_amount_publicly')->label('Show Amount on Website')->default(false),
            Textarea::make('message')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('organization_name')->searchable()->sortable(),
                TextColumn::make('amount')->numeric()->suffix(' TZS')->sortable(),
                TextColumn::make('payment_status')->badge()->color(fn (string $state): string => $state === 'confirmed' ? 'success' : 'warning'),
                TextColumn::make('approval_status')->badge()->color(fn (string $state): string => match ($state) {
                    'approved' => 'success',
                    'hidden', 'rejected' => 'danger',
                    default => 'info',
                }),
                TextColumn::make('sort_order')->label('Order')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                Action::make('confirmPayment')
                    ->label('Confirm Payment')
                    ->color('success')
                    ->visible(fn (Sponsor $record): bool => (auth()->user()?->role->canVerifyPayments() ?? false) && $record->payment_status !== 'confirmed')
                    ->requiresConfirmation()
                    ->action(fn (Sponsor $record) => $record->confirmPayment(auth()->user())),
                Action::make('approvePublic')
                    ->label('Approve for Website')
                    ->color('info')
                    ->visible(fn (Sponsor $record): bool => (auth()->user()?->role->canManageWebsite() ?? false) && $record->approval_status !== 'approved')
                    ->requiresConfirmation()
                    ->action(fn (Sponsor $record) => $record->approveForPublic(auth()->user())),
                Action::make('hidePublic')
                    ->label('Hide')
                    ->color('danger')
                    ->visible(fn (Sponsor $record): bool => (auth()->user()?->role->canManageWebsite() ?? false) && $record->approval_status === 'approved')
                    ->action(fn (Sponsor $record) => $record->update(['approval_status' => 'hidden'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSponsors::route('/'),
            'create' => CreateSponsor::route('/create'),
            'edit' => EditSponsor::route('/{record}/edit'),
        ];
    }
}
