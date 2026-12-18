<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PublicProfileResource\Pages\CreatePublicProfile;
use App\Filament\Resources\PublicProfileResource\Pages\EditPublicProfile;
use App\Filament\Resources\PublicProfileResource\Pages\ListPublicProfiles;
use App\Models\PublicProfile;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** PUB-01 / PUB-03 / PUB-04: Manage Current Leaders, Past Leaders, Walezi (Patrons), and Advisory Board. */
class PublicProfileResource extends Resource
{
    protected static ?string $model = PublicProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 36;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Leaders, Patrons & Board' : 'Viongozi, Walezi na Baraza';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canManageWebsite() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('group_type')
                ->label('Section')
                ->options([
                    'current_leader' => 'Current Leadership (Uongozi wa Sasa)',
                    'past_leader' => 'Past Mwenyekiti / Katibu (Viongozi Waliopita)',
                    'patron_local' => 'Local Patron (Mlezi wa Ndani)',
                    'patron_international' => 'International Patron (Mlezi wa Kimataifa)',
                    'advisory_board' => 'Advisory Board (Baraza la Ushauri)',
                ])
                ->required(),
            TextInput::make('name')->label('Full Name')->required()->maxLength(180),
            TextInput::make('role_sw')->label('Title (Kiswahili)')->required()->maxLength(160),
            TextInput::make('role_en')->label('Title (English)')->required()->maxLength(160),
            TextInput::make('years_served')->label('Years Served (e.g. 2022–Present)')->maxLength(60),
            TextInput::make('sort_order')->label('Display Order')->numeric()->default(10),
            FileUpload::make('photo_path')->label('Portrait Photo (optional)')->disk('public')->directory('profiles')->image()->maxSize(4096)->columnSpanFull(),
            Textarea::make('bio_sw')->label('Short Bio (Kiswahili)')->rows(2)->columnSpanFull(),
            Textarea::make('bio_en')->label('Short Bio (English)')->rows(2)->columnSpanFull(),
            Toggle::make('is_published')->label('Published on Website')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('group_type')->label('Section')->badge(),
                TextColumn::make('role_sw')->label('Cheo'),
                TextColumn::make('years_served')->label('Years')->placeholder('—'),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                IconColumn::make('is_published')->label('Live')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('group_type')->options([
                    'current_leader' => 'Current Leaders',
                    'past_leader' => 'Past Leaders',
                    'patron_local' => 'Local Patrons',
                    'patron_international' => 'International Patrons',
                    'advisory_board' => 'Advisory Board',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPublicProfiles::route('/'),
            'create' => CreatePublicProfile::route('/create'),
            'edit' => EditPublicProfile::route('/{record}/edit'),
        ];
    }
}
