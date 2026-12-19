<?php

namespace App\Filament\Member\Pages;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/** M14 (LST-05): Member's personal payment statement (invoices, receipts, and direct pay links). */
class MyPaymentStatement extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.my-payment-statement';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'My Payment Statement' : 'Taarifa Zangu za Malipo';
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Invoice::query()->where('user_id', auth()->id())->latest('created_at'))
            ->columns([
                TextColumn::make('reference')->label('Invoice Ref')->searchable(),
                TextColumn::make('invoice_type')->label('Type')->badge(),
                TextColumn::make('amount')->numeric()->suffix(' TZS')->sortable(),
                TextColumn::make('amount_usd')->label('USD')->prefix('$')->placeholder('—'),
                TextColumn::make('status')
                    ->formatStateUsing(fn ($state) => $state instanceof InvoiceStatus ? ucfirst($state->value) : ucfirst((string) $state))
                    ->badge()
                    ->color(fn ($state): string => ($state instanceof InvoiceStatus ? $state->value : $state) === 'paid' ? 'success' : 'warning'),
                TextColumn::make('receipt_number')->label('Receipt')->placeholder('—'),
                TextColumn::make('created_at')->date('d M Y')->sortable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(app()->getLocale() === 'en' ? 'Open / Pay' : 'Fungua / Lipia')
                    ->url(fn (Invoice $record): string => route('invoices.show', $record)),
                Action::make('receipt')
                    ->label(app()->getLocale() === 'en' ? 'Receipt' : 'Risiti')
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => $record->status === InvoiceStatus::Paid)
                    ->url(fn (Invoice $record): string => route('invoices.receipt', $record), shouldOpenInNewTab: true),
            ]);
    }
}
