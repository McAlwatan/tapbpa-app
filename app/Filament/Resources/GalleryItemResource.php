<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GalleryItemResource\Pages\CreateGalleryItem;
use App\Filament\Resources\GalleryItemResource\Pages\EditGalleryItem;
use App\Filament\Resources\GalleryItemResource\Pages\ListGalleryItems;
use App\Models\GalleryItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GalleryItemResource extends Resource
{
    protected static ?string $model = GalleryItem::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 32;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Gallery' : 'Picha (Gallery)';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Photo' : 'Picha';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canManageWebsite() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Photo Title')
                ->required()
                ->maxLength(255),
            Select::make('category')
                ->label('Category')
                ->options([
                    'fights' => 'Fight Nights (Mapambano)',
                    'weigh_ins' => 'Weigh-Ins (Kupima Uzito)',
                    'events' => 'Events & Press (Matukio)',
                    'leadership' => 'Leadership & BMT (Uongozi)',
                ])
                ->default('fights')
                ->required(),
            DatePicker::make('event_date')
                ->label('Date Taken'),
            TextInput::make('sort_order')
                ->label('Display Order')
                ->numeric()
                ->default(0),
            FileUpload::make('image_path')
                ->label('Photo')
                ->disk('public')
                ->directory('gallery')
                ->image()
                ->required()
                ->maxSize(5120)
                ->columnSpanFull(),
            Textarea::make('caption')
                ->label('Caption')
                ->rows(2)
                ->columnSpanFull(),
            Toggle::make('is_published')
                ->label('Published on Website')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->limit(45),
                TextColumn::make('category')->badge(),
                TextColumn::make('event_date')->date('d M Y')->sortable(),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                IconColumn::make('is_published')->label('Live')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryItems::route('/'),
            'create' => CreateGalleryItem::route('/create'),
            'edit' => EditGalleryItem::route('/{record}/edit'),
        ];
    }
}
