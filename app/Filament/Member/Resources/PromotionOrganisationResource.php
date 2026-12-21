<?php

namespace App\Filament\Member\Resources;

use App\Enums\Role;
use App\Filament\Member\Resources\PromotionOrganisationResource\Pages\CreatePromotionOrganisation;
use App\Filament\Member\Resources\PromotionOrganisationResource\Pages\EditPromotionOrganisation;
use App\Filament\Member\Resources\PromotionOrganisationResource\Pages\ListPromotionOrganisations;
use App\Models\PromotionOrganisation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** M6 (ORG-01..ORG-07): Promoter's own promotion organisations. */
class PromotionOrganisationResource extends Resource
{
    protected static ?string $model = PromotionOrganisation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'My Organisations' : 'Kampuni Zangu za Ukuzaji';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Promotion Organisation' : 'Kampuni ya Ukuzaji';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === Role::Promoter;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(app()->getLocale() === 'en' ? 'Organisation Name' : 'Jina la Kampuni / Taasisi')
                ->required()
                ->maxLength(255),
            TextInput::make('founder_name')
                ->label(app()->getLocale() === 'en' ? 'Founder Name' : 'Jina la Mwanzilishi')
                ->required()
                ->maxLength(255),
            TextInput::make('co_founder_name')
                ->label(app()->getLocale() === 'en' ? 'Co-Founder Name (optional)' : 'Mwanzilishi Mwenza (hiari)')
                ->maxLength(255),
            Select::make('brela_entity_type')
                ->label('BRELA Entity Type')
                ->options(['business_name' => 'Business Name (Cap 213)', 'company' => 'Company (Cap 212)'])
                ->default('business_name')
                ->required(),
            TextInput::make('brela_number')
                ->label('BRELA Registration No.')
                ->placeholder('e.g. 541570')
                ->required()
                ->maxLength(100),
            TextInput::make('bmt_number')
                ->label('BMT Number (optional)')
                ->maxLength(100),
            FileUpload::make('logo_path')
                ->label(app()->getLocale() === 'en' ? 'Organisation Logo' : 'Nembo (Logo)')
                ->disk('public')
                ->directory('org-logos')
                ->image()
                ->maxSize(4096),
            FileUpload::make('supporting_doc_path')
                ->label(app()->getLocale() === 'en' ? 'Supporting Document (BRELA/BMT PDF or Image)' : 'Nyaraka za Uthibitisho (PDF/Picha)')
                ->disk('local')
                ->directory('org-docs')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(8192),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('brela_number')->label('BRELA'),
                TextColumn::make('bmt_number')->label('BMT')->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'needs_correction' => 'warning',
                        'rejected' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('office_note')->label('Office Note')->limit(45)->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotionOrganisations::route('/'),
            'create' => CreatePromotionOrganisation::route('/create'),
            'edit' => EditPromotionOrganisation::route('/{record}/edit'),
        ];
    }
}
