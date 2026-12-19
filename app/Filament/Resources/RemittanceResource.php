<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RemittanceResource\Pages\CreateRemittance;
use App\Filament\Resources\RemittanceResource\Pages\ListRemittances;
use App\Models\Remittance;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** M11 (REM): Record money passed on to BMT & Boxers' Association (Mweka Hazina creates; Mwenyekiti/Katibu read-only). */
class RemittanceResource extends Resource
{
    protected static ?string $model = Remittance::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 18;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Pass-On Remittances' : 'Malipo Yaliyowasilishwa (BMT)';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewPayments() ?? false;
    }

    public static function canCreate(): bool
    {
        // Appendix A: Only Mweka Hazina records money passed on to BMT and the Boxers' Association.
        return auth()->user()?->role->canVerifyPayments() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('receiver')
                ->label('Receiver Body')
                ->options([
                    'bmt' => 'BMT (Baraza la Michezo la Taifa)',
                    'boxers_association' => "Boxers' Association (Chama cha Wapiganaji)",
                ])
                ->required(),
            TextInput::make('period_label')
                ->label('Period Covered')
                ->placeholder('e.g. 2026/2027 — Q1 or Dec 2026')
                ->required()
                ->maxLength(80),
            TextInput::make('amount')
                ->label('Amount Passed On (TZS)')
                ->numeric()
                ->minValue(1000)
                ->required(),
            DatePicker::make('remitted_on')
                ->label('Transfer Date')
                ->default(now())
                ->required(),
            TextInput::make('bank_reference')
                ->label('Bank Transfer Reference')
                ->required()
                ->maxLength(120),
            FileUpload::make('proof_path')
                ->label('Bank Transfer Proof (PDF/JPG/PNG)')
                ->disk('local')
                ->directory('remittances')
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
                TextColumn::make('receiver')
                    ->formatStateUsing(fn (string $state): string => $state === 'bmt' ? 'BMT' : "Boxers' Assoc.")
                    ->badge()
                    ->color('info'),
                TextColumn::make('period_label')->label('Period')->searchable(),
                TextColumn::make('amount')->numeric()->suffix(' TZS')->sortable(),
                TextColumn::make('remitted_on')->label('Date')->date('d M Y')->sortable(),
                TextColumn::make('bank_reference')->label('Bank Ref')->searchable(),
                TextColumn::make('recorder.name')->label('Recorded By'),
            ])
            ->defaultSort('remitted_on', 'desc')
            ->filters([
                SelectFilter::make('receiver')->options([
                    'bmt' => 'BMT',
                    'boxers_association' => "Boxers' Association",
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRemittances::route('/'),
            'create' => CreateRemittance::route('/create'),
        ];
    }
}
