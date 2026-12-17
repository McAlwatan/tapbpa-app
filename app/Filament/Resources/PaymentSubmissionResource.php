<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentSubmissionResource\Pages\ListPaymentSubmissions;
use App\Models\PaymentSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Mweka Hazina payment verification & audit queue (handles manual CRDB slips + logs ClickPesa auto-payments). */
class PaymentSubmissionResource extends Resource
{
    protected static ?string $model = PaymentSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?int $navigationSort = 16;

    public static function getNavigationLabel(): string
    {
        return __('portal.invoices.payments_nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.invoices.payment_single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.invoices.payments_nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = PaymentSubmission::where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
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
        return parent::getEloquentQuery()->with(['invoice.feeType', 'user', 'reviewer']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice.reference')
                    ->label(__('portal.invoices.reference'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('portal.review.applicant'))
                    ->searchable(),
                TextColumn::make('channel')
                    ->label(__('portal.invoices.channel'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('portal.invoices.channels.' . $state)),
                TextColumn::make('provider_reference')
                    ->label(__('portal.invoices.tx_ref'))
                    ->searchable(),
                TextColumn::make('amount')
                    ->label(__('portal.invoices.amount'))
                    ->numeric()
                    ->suffix(' TZS')
                    ->description(fn (PaymentSubmission $r): ?string => $r->hasAmountMismatch() ? __('portal.invoices.amount_mismatch') : null)
                    ->color(fn (PaymentSubmission $r): ?string => $r->hasAmountMismatch() ? 'danger' : null),
                TextColumn::make('status')
                    ->label(__('portal.review.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'pending' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('slip_path')
                    ->label(__('portal.invoices.slip'))
                    ->formatStateUsing(fn (?string $state): string => $state ? __('portal.onboarding.view') . ' ↗' : '-')
                    ->url(fn (PaymentSubmission $r): ?string => $r->slip_path ? route('payments.slip', $r) : null, shouldOpenInNewTab: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label(__('portal.invoices.confirm'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (PaymentSubmission $r): bool => $r->status === 'pending'
                        && (auth()->user()?->role->canVerifyPayments() ?? false)
                        && $r->user_id !== auth()->id())
                    ->action(function (PaymentSubmission $record): void {
                        abort_unless(auth()->user()->role->canVerifyPayments(), 403);
                        abort_if($record->user_id === auth()->id(), 403);
                        $record->invoice->markPaid($record, auth()->user());
                        Notification::make()->title(__('portal.invoices.confirmed_toast'))->success()->send();
                    }),
                Action::make('reject')
                    ->label(__('portal.review.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PaymentSubmission $r): bool => $r->status === 'pending'
                        && (auth()->user()?->role->canVerifyPayments() ?? false)
                        && $r->user_id !== auth()->id())
                    ->form([
                        Textarea::make('reason')
                            ->label(__('portal.review.reject_reason'))
                            ->required()
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->action(function (PaymentSubmission $record, array $data): void {
                        $record->reject(auth()->user(), $data['reason']);
                        Notification::make()->title(__('portal.invoices.rejected_toast'))->danger()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentSubmissions::route('/'),
        ];
    }
}
