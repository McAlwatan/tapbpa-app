<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsPostResource\Pages\CreateNewsPost;
use App\Filament\Resources\NewsPostResource\Pages\EditNewsPost;
use App\Filament\Resources\NewsPostResource\Pages\ListNewsPosts;
use App\Models\NewsPost;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'News & Updates' : 'Habari na Taarifa';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'News Article' : 'Habari';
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
                ->label('Headline')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Select::make('category')
                ->label('Category')
                ->options([
                    'announcement' => 'Official Announcement (Tangazo Rasmi)',
                    'fight_news' => 'Fight News (Habari za Mapambano)',
                    'bmt_update' => 'BMT Update (Taarifa za BMT)',
                    'press_release' => 'Press Release (Taarifa kwa Umma)',
                ])
                ->default('announcement')
                ->required(),
            DateTimePicker::make('published_at')
                ->label('Publish Date')
                ->default(now()),
            FileUpload::make('cover_image')
                ->label('Cover Image')
                ->disk('public')
                ->directory('news')
                ->image()
                ->maxSize(5120)
                ->columnSpanFull(),
            Textarea::make('excerpt')
                ->label('Short Summary')
                ->rows(2)
                ->columnSpanFull(),
            Textarea::make('body')
                ->label('Full Article')
                ->required()
                ->rows(10)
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
                TextColumn::make('title')->searchable()->sortable()->limit(50),
                TextColumn::make('category')->badge(),
                TextColumn::make('published_at')->label('Published')->date('d M Y')->sortable(),
                IconColumn::make('is_published')->label('Live')->boolean(),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                SelectFilter::make('category')->options([
                    'announcement' => 'Announcement',
                    'fight_news' => 'Fight News',
                    'bmt_update' => 'BMT Update',
                    'press_release' => 'Press Release',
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
            'index' => ListNewsPosts::route('/'),
            'create' => CreateNewsPost::route('/create'),
            'edit' => EditNewsPost::route('/{record}/edit'),
        ];
    }
}
