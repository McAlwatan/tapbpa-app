<?php

namespace App\Filament\Member\Resources;

use App\Enums\Role;
use App\Filament\Member\Resources\BoxerResource\Pages\CreateBoxer;
use App\Filament\Member\Resources\BoxerResource\Pages\EditBoxer;
use App\Filament\Member\Resources\BoxerResource\Pages\ListBoxers;
use App\Models\Boxer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** M10 (BOX-01 / BOX-05): Agent's own boxers. */
class BoxerResource extends Resource
{
    protected static ?string $model = Boxer::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 12;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'My Boxers' : 'Mabondia Wangu';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === Role::Agent;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('full_name')->label('Boxer Full Name')->required()->maxLength(180),
            TextInput::make('nickname')->label('Ring Name / Nickname')->maxLength(120),
            TextInput::make('weight_class')->label('Weight Class')->placeholder('e.g. Welterweight')->maxLength(120),
            TextInput::make('boxrec_id')->label('BoxRec ID')->maxLength(60),
            TextInput::make('passport_number')->label('Passport Number')->maxLength(60),
            TextInput::make('license_number')->label('BMT License No.')->maxLength(60),
            DatePicker::make('date_of_birth')->label('Date of Birth'),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->searchable()->sortable(),
                TextColumn::make('weight_class')->placeholder('—'),
                TextColumn::make('boxrec_id')->label('BoxRec')->placeholder('—'),
                TextColumn::make('license_number')->label('License')->placeholder('—'),
                TextColumn::make('trips_count')->label('Trips')->counts('trips'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoxers::route('/'),
            'create' => CreateBoxer::route('/create'),
            'edit' => EditBoxer::route('/{record}/edit'),
        ];
    }
}
