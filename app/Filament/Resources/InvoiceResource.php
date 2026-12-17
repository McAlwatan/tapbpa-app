<?php

namespace App\Filament\Resources;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\InvoiceResource\Pages\ListInvoices;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Office financial ledger of all issued invoices and confirmed receipts (M7). */
class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 15;

    public static function getNavigationLabel(): string
    {
        return __('portal.invoices.nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.invoices.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.invoices.nav');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewPayments() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'feeType']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')
                    ->label(__('portal.invoices.reference'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('portal.review.applicant'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('feeType.name_sw')
                    ->label(__('portal.fees.fee'))
                    ->state(fn (Invoice $record): string => $record->feeType?->name() ?? '-')
                    ->wrap(),
                TextColumn::make('amount')
                    ->label(__('portal.invoices.amount'))
                    ->numeric()
                    ->suffix(' TZS')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('portal.review.status'))
                    ->badge()
                    ->color(fn (InvoiceStatus $state): string => $state->color())
                    ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('receipt_number')
                    ->label(__('portal.invoices.receipt_no'))
                    ->placeholder('-')
                    ->url(fn (Invoice $record): ?string => $record->receipt_number ? route('invoices.receipt', $record) : null, shouldOpenInNewTab: true)
                    ->searchable(),
                TextColumn::make('paid_at')
                    ->label(__('portal.invoices.paid_at'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Africa/Dar_es_Salaam')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('portal.review.status'))
                    ->options(collect(InvoiceStatus::cases())
                        ->mapWithKeys(fn (InvoiceStatus $s) => [$s->value => $s->label()])
                        ->all()),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
        ];
    }
}
