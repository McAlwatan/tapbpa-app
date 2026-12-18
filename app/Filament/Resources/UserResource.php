<?php

namespace App\Filament\Resources;

use App\Enums\Role;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use App\Support\Audit;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

/** ADM-01, ADM-02, AUTH-09, ROLE-07: Staff & member account management (Mwenyekiti & Katibu only). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|UnitEnum|null $navigationGroup = 'Utawala / Admin';

    protected static ?int $navigationSort = 40;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Users & Staff' : 'Watumiaji na Watendaji';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'User Account' : 'Akaunti ya Mtumiaji';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canManageFees() ?? false;
    }

    public static function canDelete($record): bool
    {
        // DAT-05: Deactivate accounts instead of deleting them so financial/audit history is preserved.
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Full Name')
                ->required()
                ->maxLength(160),
            TextInput::make('phone')
                ->label('Phone Number')
                ->required()
                ->maxLength(30)
                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? (Phone::normalize($state) ?? $state) : $state),
            Select::make('role')
                ->label('Role')
                ->options([
                    Role::Mwenyekiti->value => 'Mwenyekiti',
                    Role::Katibu->value => 'Katibu',
                    Role::KatibuMsaidizi->value => 'Katibu Msaidizi',
                    Role::MwekaHazina->value => 'Mweka Hazina',
                    Role::Promoter->value => 'Promota',
                    Role::Agent->value => 'Wakala',
                ])
                ->required(),
            TextInput::make('password')
                ->label('Temporary Password (min 8 chars)')
                ->password()
                ->minLength(8)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
            Toggle::make('must_change_password')
                ->label('Force password change on next login')
                ->default(true),
            Toggle::make('is_active')
                ->label('Account Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('role')
                    ->formatStateUsing(fn ($state) => $state instanceof Role ? $state->label() : (string) $state)
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('must_change_password')->label('Temp PW')->boolean(),
                TextColumn::make('created_at')->date('d M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')->options([
                    Role::Mwenyekiti->value => 'Mwenyekiti',
                    Role::Katibu->value => 'Katibu',
                    Role::KatibuMsaidizi->value => 'Katibu Msaidizi',
                    Role::MwekaHazina->value => 'Mweka Hazina',
                    Role::Promoter->value => 'Promota',
                    Role::Agent->value => 'Wakala',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resetPassword')
                    ->label(app()->getLocale() === 'en' ? 'Reset Password' : 'Badili Nenosiri')
                    ->color('warning')
                    ->form([
                        TextInput::make('temp_password')
                            ->label('New Temporary Password (min 8 chars)')
                            ->password()
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->forceFill([
                            'password' => Hash::make($data['temp_password']),
                            'must_change_password' => true,
                        ])->save();

                        Audit::record('password_reset_by_office', $record->name, $record, [
                            'target_user_id' => $record->id,
                        ]);
                    }),
                Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? 'Deactivate' : 'Reactivate')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->visible(fn (User $record): bool => $record->id !== auth()->id())
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $next = ! $record->is_active;
                        $record->forceFill(['is_active' => $next])->save();

                        Audit::record($next ? 'account_reactivated' : 'account_deactivated', $record->name, $record, [
                            'target_user_id' => $record->id,
                        ]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
