<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FightNightResource\Pages\ListFightNights;
use App\Models\FightNight;
use App\Support\Audit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** M9 (FGT-05 / FGT-14): Office view of all Fight Nights, BMT permit number recording, and permit printing. */
class FightNightResource extends Resource
{
    protected static ?string $model = FightNight::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static ?int $navigationSort = 13;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Fight Nights & Permits' : 'Mapambano na Vibali (BUTI)';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->isOffice() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Promoter')->searchable(),
                TextColumn::make('organisation.name')->label('Organisation'),
                TextColumn::make('event_date')->date('d M Y')->sortable(),
                TextColumn::make('bouts_count')->label('BUTI')->counts('bouts'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'permit_issued', 'paid' => 'success',
                    'invoiced' => 'warning',
                    'cancelled' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('permit_number')->label('TAPBPA Permit')->placeholder('—')->searchable(),
                TextColumn::make('bmt_permit_number')->label('BMT Permit')->placeholder('—')->searchable(),
            ])
            ->defaultSort('event_date', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'invoiced' => 'Invoiced',
                    'permit_issued' => 'Permit Issued',
                    'cancelled' => 'Cancelled',
                ]),
            ])
            ->recordActions([
                Action::make('recordBmtPermit')
                    ->label(app()->getLocale() === 'en' ? 'Record BMT Permit No.' : 'Weka Namba ya BMT')
                    ->visible(fn (): bool => auth()->user()?->role->canReviewApplications() ?? false)
                    ->form([
                        TextInput::make('bmt_permit_number')->label('BMT Permit Number')->required()->maxLength(80),
                    ])
                    ->action(function (FightNight $record, array $data): void {
                        $record->update(['bmt_permit_number' => $data['bmt_permit_number']]);
                        Audit::record('bmt_permit_recorded', $data['bmt_permit_number'] . ' · ' . $record->title, $record);
                    }),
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
        ];
    }
}
