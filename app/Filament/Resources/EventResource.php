<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventResource\Pages\CreateEvent;
use App\Filament\Resources\EventResource\Pages\EditEvent;
use App\Filament\Resources\EventResource\Pages\ListEvents;
use App\Models\Event;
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

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Tovuti / Website';

    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Events & Fights' : 'Mapambano na Matukio';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Event / Fight' : 'Pambano / Tukio';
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
                ->label('Event Title')
                ->required()
                ->maxLength(255),
            TextInput::make('bout_headline')
                ->label('Main Bout / Headline')
                ->placeholder('e.g. East Africa Super Welterweight Title Bout')
                ->maxLength(255),
            TextInput::make('weight_class')
                ->label('Weight Class & Rounds')
                ->placeholder('e.g. Super Welterweight — 12 Rounds')
                ->maxLength(150),
            DateTimePicker::make('event_date')
                ->label('Date & Time')
                ->required(),
            TextInput::make('venue')
                ->label('Venue')
                ->required()
                ->maxLength(255),
            TextInput::make('city')
                ->label('City')
                ->default('Dar es Salaam')
                ->required()
                ->maxLength(120),
            TextInput::make('promoter_name')
                ->label('Promoter / Organiser')
                ->maxLength(255),
            Select::make('status')
                ->label('Status')
                ->options([
                    'upcoming' => 'Upcoming (Linalokuja)',
                    'completed' => 'Completed (Limekamilika)',
                    'cancelled' => 'Cancelled (Limeahirishwa)',
                ])
                ->default('upcoming')
                ->required(),
            TextInput::make('ticket_info')
                ->label('Ticket / Entry Info')
                ->placeholder('e.g. VIP TZS 50,000 | Regular TZS 15,000')
                ->maxLength(255),
            FileUpload::make('poster_path')
                ->label('Event Poster / Banner')
                ->disk('public')
                ->directory('events')
                ->image()
                ->maxSize(5120),
            Textarea::make('summary')
                ->label('Event Description')
                ->rows(4)
                ->columnSpanFull(),
            Textarea::make('result_summary')
                ->label('Fight Results (for Past Events)')
                ->rows(3)
                ->columnSpanFull(),
            Toggle::make('is_featured')
                ->label('Feature on Home Page Hero / Spotlight')
                ->default(false),
            Toggle::make('is_published')
                ->label('Published on Website')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->limit(40),
                TextColumn::make('event_date')->label('Date')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('city')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'upcoming' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                IconColumn::make('is_published')->label('Live')->boolean(),
            ])
            ->defaultSort('event_date', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'upcoming' => 'Upcoming',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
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
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}
