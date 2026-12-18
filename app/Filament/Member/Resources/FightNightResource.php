<?php

namespace App\Filament\Member\Resources;

use App\Enums\Role;
use App\Filament\Member\Resources\FightNightResource\Pages\CreateFightNight;
use App\Filament\Member\Resources\FightNightResource\Pages\EditFightNight;
use App\Filament\Member\Resources\FightNightResource\Pages\ListFightNights;
use App\Models\FightNight;
use App\Models\PromotionOrganisation;
use App\Support\MemberGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** M9 (FGT-01..FGT-16): Promoter Fight Nights & BUTI permits. */
class FightNightResource extends Resource
{
    protected static ?string $model = FightNight::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'My Fight Nights (BUTI)' : 'Mapambano Yangu (BUTI)';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === Role::Promoter;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        if (! $user || $user->role !== Role::Promoter) {
            return false;
        }

        // FGT-16 / GATE-02: Block creating new fight nights when annual fees are overdue.
        return ! MemberGate::isRestricted($user);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id())->withCount('bouts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('promotion_organisation_id')
                ->label(app()->getLocale() === 'en' ? 'Approved Promotion Organisation' : 'Kampuni ya Ukuzaji Iliyoidhinishwa')
                ->options(fn () => PromotionOrganisation::where('user_id', auth()->id())
                    ->where('status', 'approved')
                    ->pluck('name', 'id'))
                ->required(),
            TextInput::make('title')->label('Event / Fight Night Title')->required()->maxLength(200),
            DatePicker::make('event_date')->label('Event Date')->required(),
            TextInput::make('venue')->label('Venue')->required()->maxLength(200),
            TextInput::make('city')->label('City')->default('Dar es Salaam')->required()->maxLength(120),
            Textarea::make('notes')->label('Notes')->rows(2)->columnSpanFull(),
            Repeater::make('bouts')
                ->relationship('bouts')
                ->label(app()->getLocale() === 'en' ? 'Fights (BUTI)' : 'Mapambano (BUTI)')
                ->schema([
                    TextInput::make('boxer_red_name')->label('Red Corner Boxer')->required(),
                    TextInput::make('boxer_blue_name')->label('Blue Corner Boxer')->required(),
                    TextInput::make('weight_class')->label('Weight Class')->placeholder('e.g. Welterweight'),
                    TextInput::make('rounds')->numeric()->default(8)->minValue(4)->maxValue(12)->required(),
                    Select::make('size')->label('Fight Size')->options([
                        'small' => 'Small Fight (50,000 TZS)',
                        'big' => 'Big Fight / Main Card (150,000 TZS)',
                    ])->default('small')->required(),
                    Toggle::make('is_main_card')->label('Main Card')->default(false),
                ])
                ->columns(2)
                ->minItems(1)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('organisation.name')->label('Organisation'),
                TextColumn::make('event_date')->date('d M Y')->sortable(),
                TextColumn::make('bouts_count')->label('BUTI')->counts('bouts'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'permit_issued', 'paid' => 'success',
                    'invoiced' => 'warning',
                    'cancelled' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('permit_number')->label('Permit No.')->placeholder('—'),
            ])
            ->defaultSort('event_date', 'desc')
            ->recordActions([
                EditAction::make()->visible(fn (FightNight $record): bool => $record->status === 'draft'),
                Action::make('issueInvoice')
                    ->label(app()->getLocale() === 'en' ? 'Generate Invoice' : 'Toa Ankara')
                    ->color('primary')
                    ->visible(fn (FightNight $record): bool => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(function (FightNight $record) {
                        $invoice = $record->generateInvoice();

                        return redirect()->route('invoices.show', $invoice);
                    }),
                Action::make('payInvoice')
                    ->label(app()->getLocale() === 'en' ? 'View / Pay Invoice' : 'Lipia Ankara')
                    ->color('warning')
                    ->visible(fn (FightNight $record): bool => $record->status === 'invoiced' && filled($record->invoice_id))
                    ->url(fn (FightNight $record): string => route('invoices.show', $record->invoice_id)),
                Action::make('printPermit')
                    ->label(app()->getLocale() === 'en' ? 'Print Permit' : 'Chapisha Kibali')
                    ->color('success')
                    ->visible(fn (FightNight $record): bool => filled($record->permit_number))
                    ->url(fn (FightNight $record): string => route('fights.permit', $record), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFightNights::route('/'),
            'create' => CreateFightNight::route('/create'),
            'edit' => EditFightNight::route('/{record}/edit'),
        ];
    }
}
