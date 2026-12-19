<?php

namespace App\Filament\Member\Resources;

use App\Enums\Role;
use App\Filament\Member\Resources\BoxerTripResource\Pages\CreateBoxerTrip;
use App\Filament\Member\Resources\BoxerTripResource\Pages\EditBoxerTrip;
use App\Filament\Member\Resources\BoxerTripResource\Pages\ListBoxerTrips;
use App\Models\Boxer;
use App\Models\BoxerTrip;
use App\Support\MemberGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** M10 (BOX-02..BOX-05): Agent's international boxer trips abroad. */
class BoxerTripResource extends Resource
{
    protected static ?string $model = BoxerTrip::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-europe-africa';

    protected static ?int $navigationSort = 13;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Trips Abroad' : 'Safari za Nje ya Nchi';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === Role::Agent;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user && $user->role === Role::Agent && ! MemberGate::isRestricted($user);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id())->with('boxer');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('boxer_id')
                ->label('Boxer')
                ->options(fn () => Boxer::where('user_id', auth()->id())->pluck('full_name', 'id'))
                ->required(),
            TextInput::make('destination_country')->label('Destination Country')->required()->maxLength(120),
            TextInput::make('destination_city')->label('City')->maxLength(120),
            TextInput::make('opponent_name')->label('Opponent Name')->maxLength(180),
            TextInput::make('promoter_or_event')->label('Host Promoter / Event')->maxLength(200),
            DatePicker::make('travel_date')->label('Departure Date')->required(),
            DatePicker::make('fight_date')->label('Fight Date'),
            FileUpload::make('document_path')
                ->label('Contract / Invitation / Medical (PDF or Image)')
                ->disk('local')
                ->directory('boxer-trips')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(8192)
                ->columnSpanFull(),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('boxer.full_name')->label('Boxer')->searchable()->sortable(),
                TextColumn::make('destination_country')->label('Country')->searchable(),
                TextColumn::make('travel_date')->date('d M Y')->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'confirmed' => 'success',
                    'invoiced' => 'warning',
                    'cancelled' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('confirmation_number')->label('Confirmation No.')->placeholder('—'),
            ])
            ->defaultSort('travel_date', 'desc')
            ->recordActions([
                EditAction::make()->visible(fn (BoxerTrip $record): bool => $record->status === 'draft'),
                Action::make('requestClearance')
                    ->label(app()->getLocale() === 'en' ? 'Submit for Clearance' : 'Omba Kibali cha Safari')
                    ->color('primary')
                    ->visible(fn (BoxerTrip $record): bool => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(function (BoxerTrip $record) {
                        $invoice = $record->requestClearance();
                        if ($invoice) {
                            return redirect()->route('invoices.show', $invoice);
                        }
                    }),
                Action::make('payInvoice')
                    ->label('Pay Invoice')
                    ->color('warning')
                    ->visible(fn (BoxerTrip $record): bool => $record->status === 'invoiced' && filled($record->invoice_id))
                    ->url(fn (BoxerTrip $record): string => route('invoices.show', $record->invoice_id)),
                Action::make('printConfirmation')
                    ->label(app()->getLocale() === 'en' ? 'Print Confirmation' : 'Chapisha Uthibitisho')
                    ->color('success')
                    ->visible(fn (BoxerTrip $record): bool => filled($record->confirmation_number))
                    ->url(fn (BoxerTrip $record): string => route('trips.confirmation', $record), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoxerTrips::route('/'),
            'create' => CreateBoxerTrip::route('/create'),
            'edit' => EditBoxerTrip::route('/{record}/edit'),
        ];
    }
}
