<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentTypeResource\Pages\CreateDocumentType;
use App\Filament\Resources\DocumentTypeResource\Pages\EditDocumentType;
use App\Filament\Resources\DocumentTypeResource\Pages\ListDocumentTypes;
use App\Models\DocumentType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** ADM-03 / DOC-05: Manage required onboarding document types without code changes. */
class DocumentTypeResource extends Resource
{
    protected static ?string $model = DocumentType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = 'Utawala / Admin';

    protected static ?int $navigationSort = 41;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Document Types' : 'Aina za Nyaraka';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Document Type' : 'Aina ya Nyaraka';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canManageFees() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Code (unique key)')
                ->required()
                ->maxLength(64)
                ->disabled(fn (string $operation): bool => $operation === 'edit'),
            TextInput::make('name_sw')
                ->label('Swahili Name')
                ->required()
                ->maxLength(160),
            TextInput::make('name_en')
                ->label('English Name')
                ->required()
                ->maxLength(160),
            Select::make('applies_to')
                ->label('Applies To')
                ->options([
                    'both' => 'Promoters & Agents (Wote)',
                    'promoter' => 'Promoters Only (Mapromota)',
                    'agent' => 'Agents Only (Mawakala)',
                ])
                ->default('both')
                ->required(),
            TextInput::make('sort_order')
                ->label('Order')
                ->numeric()
                ->default(10),
            Toggle::make('is_required')
                ->label('Required for Submission')
                ->default(true),
            Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name_sw')->label('Kiswahili')->searchable(),
                TextColumn::make('name_en')->label('English')->searchable(),
                TextColumn::make('applies_to')->badge(),
                IconColumn::make('is_required')->label('Required')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('sort_order')->label('Order')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocumentTypes::route('/'),
            'create' => CreateDocumentType::route('/create'),
            'edit' => EditDocumentType::route('/{record}/edit'),
        ];
    }
}
