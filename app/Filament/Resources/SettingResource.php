<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingResource\Pages\EditSetting;
use App\Filament\Resources\SettingResource\Pages\ListSettings;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Bank details, exchange rate and other payment settings. */
class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('portal.settings.nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.settings.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.settings.nav');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewFees() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->role->canManageFees() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('value')
                ->label(fn (?Setting $record): string => $record?->label() ?? __('portal.settings.value'))
                ->helperText(fn (?Setting $record): ?string => $record?->help())
                ->numeric(fn (?Setting $record): bool => $record?->type === 'number')
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('portal.settings.name'))
                    ->state(fn (Setting $record): string => $record->label()),
                TextColumn::make('value')
                    ->label(__('portal.settings.value'))
                    ->placeholder(__('portal.settings.not_set')),
                TextColumn::make('updated_at')
                    ->label(__('portal.settings.changed'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Africa/Dar_es_Salaam'),
            ])
            ->defaultSort('id')
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSettings::route('/'),
            'edit' => EditSetting::route('/{record}/edit'),
        ];
    }
}
