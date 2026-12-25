<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Support\FinancialYear;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;

/**
 * Internal Promoter Fund (Mfuko wa Mapromota — TZS 1,000,000/yr) Paid/Unpaid directory.
 * Applies strictly to Promoters (Agents are excluded).
 */
class PromoterFundStatus extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 27;

    protected string $view = 'filament.pages.promoter-fund-status';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Promoter Fund (1M/yr)' : 'Mfuko wa Mapromota (1M)';
    }

    public function getTitle(): string
    {
        $fy = FinancialYear::forDate();

        return static::getNavigationLabel() . " — {$fy}";
    }

    protected function getHeaderActions(): array
    {
        $isOfficeBilling = in_array(auth()->user()?->role, [Role::Mwenyekiti, Role::Katibu, Role::MwekaHazina], true);

        if (! $isOfficeBilling) {
            return [];
        }

        return [
            Action::make('issue_promoter_fund')
                ->label(app()->getLocale() === 'en' ? 'Issue 1M Fund Invoices' : 'Toa Ankara za Mfuko (1M)')
                ->icon('heroicon-o-document-plus')
                ->color('primary')
                ->requiresConfirmation()
                ->action(function (): void {
                    Artisan::call('tapbpa:issue-promoter-fund');
                    Notification::make()
                        ->title(trim(Artisan::output()) ?: 'Promoter Fund invoices issued.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        $user = auth()->user();
        $fy = FinancialYear::forDate();
        $amount = FeeType::amountFor('promoter_fund') ?? 1000000;

        $myPaid = $user && $user->role === Role::Promoter
            ? Invoice::where('user_id', $user->id)
                ->where('invoice_type', 'promoter_fund')
                ->where('financial_year', $fy)
                ->where('status', InvoiceStatus::Paid->value)
                ->exists()
            : false;

        return [
            'fy' => $fy,
            'amount' => $amount,
            'isPromoter' => $user?->role === Role::Promoter,
            'myPaid' => $myPaid,
            'isEn' => app()->getLocale() === 'en',
        ];
    }

    public function table(Table $table): Table
    {
        $fy = FinancialYear::forDate();
        $paidUserIds = Invoice::where('invoice_type', 'promoter_fund')
            ->where('financial_year', $fy)
            ->where('status', InvoiceStatus::Paid->value)
            ->pluck('user_id')
            ->all();

        return $table
            ->query(
                MemberProfile::query()
                    ->with('user:id,name,role')
                    ->where('status', MemberStatus::Active->value)
                    ->whereHas('user', fn (Builder $q) => $q->where('role', Role::Promoter->value))
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label(app()->getLocale() === 'en' ? 'Promoter Name' : 'Jina la Promota')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('region')
                    ->label(app()->getLocale() === 'en' ? 'Region' : 'Mkoa')
                    ->placeholder('—'),
                TextColumn::make('fund_status')
                    ->label(app()->getLocale() === 'en' ? "Promoter Fund ({$fy})" : "Mfuko ({$fy})")
                    ->state(fn (MemberProfile $record): string => in_array($record->user_id, $paidUserIds, true)
                        ? (app()->getLocale() === 'en' ? 'Paid' : 'Amelipa')
                        : (app()->getLocale() === 'en' ? 'Unpaid' : 'Hajalipa'))
                    ->badge()
                    ->color(fn (MemberProfile $record): string => in_array($record->user_id, $paidUserIds, true) ? 'success' : 'danger'),
            ])
            ->defaultSort('id', 'desc');
    }
}
