<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FeeTypeResource\Pages\EditFeeType;
use App\Filament\Resources\FeeTypeResource\Pages\ListFeeTypes;
use App\Models\FeeType;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The list of fees and their amounts. The set of fees is fixed in code; officials change amounts here. */
class FeeTypeResource extends Resource
{
    protected static ?string $model = FeeType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return __('portal.fees.nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.fees.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.fees.nav');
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
            TextInput::make('amount')
                ->label(__('portal.fees.amount'))
                ->numeric()
                ->minValue(0)
                ->prefix('TZS')
                ->helperText(__('portal.fees.helper')),
            Toggle::make('is_active')
                ->label(__('portal.fees.active')),
            TextInput::make('name_sw')
                ->label(__('portal.fees.name_sw'))
                ->required()
                ->maxLength(120),
            TextInput::make('name_en')
                ->label(__('portal.fees.name_en'))
                ->required()
                ->maxLength(120),
            Textarea::make('note_sw')
                ->label(__('portal.fees.note') . ' (SW)')
                ->rows(2),
            Textarea::make('note_en')
                ->label(__('portal.fees.note') . ' (EN)')
                ->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('portal.fees.fee'))
                    ->state(fn (FeeType $record): string => $record->name())
                    ->wrap(),
                TextColumn::make('amount')
                    ->label(__('portal.fees.amount'))
                    ->numeric()
                    ->placeholder(__('portal.fees.not_set')),
                TextColumn::make('unit')
                    ->label(__('portal.fees.unit'))
                    ->formatStateUsing(fn (string $state): string => __('portal.fees.units.' . $state)),
                TextColumn::make('payer')
                    ->label(__('portal.fees.payer'))
                    ->formatStateUsing(fn (string $state): string => __('portal.fees.payers.' . $state)),
                TextColumn::make('beneficiary')
                    ->label(__('portal.fees.beneficiary'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('portal.fees.beneficiaries.' . $state)),
                IconColumn::make('is_active')
                    ->label(__('portal.fees.active'))
                    ->boolean(),
            ])
            ->defaultSort('id')
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeeTypes::route('/'),
            'edit' => EditFeeType::route('/{record}/edit'),
        ];
    }
}
