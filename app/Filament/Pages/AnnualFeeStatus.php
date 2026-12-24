<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Support\FinancialYear;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * ANN-05 / ANN-06 / BR-15: Internal-only Paid / Unpaid Annual Fee Status list.
 * Shows Member Name, Role, Financial Year, and Paid/Unpaid Status ONLY — NEVER amounts or phone numbers.
 */
class AnnualFeeStatus extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 26;

    protected string $view = 'filament.pages.annual-fee-status';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Annual Fees (Paid / Unpaid)' : 'Ada ya Mwaka (Waliolipa)';
    }

    public function getTitle(): string
    {
        $fy = FinancialYear::forDate();

        return static::getNavigationLabel() . " — {$fy}";
    }

    public function table(Table $table): Table
    {
        $fy = FinancialYear::forDate();
        $paidUserIds = Invoice::where('invoice_type', 'annual')
            ->where('financial_year', $fy)
            ->where('status', InvoiceStatus::Paid->value)
            ->pluck('user_id')
            ->all();

        return $table
            ->query(
                MemberProfile::query()
                    ->with('user:id,name,role')
                    ->where('status', MemberStatus::Active->value)
                    ->whereHas('user', fn (Builder $q) => $q->whereIn('role', [Role::Promoter->value, Role::Agent->value]))
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label(app()->getLocale() === 'en' ? 'Member Name' : 'Jina la Mwanachama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.role')
                    ->label(app()->getLocale() === 'en' ? 'Category' : 'Aina')
                    ->formatStateUsing(fn ($state) => $state instanceof Role ? $state->label() : (string) $state)
                    ->badge()
                    ->color('info'),
                TextColumn::make('annual_status')
                    ->label(app()->getLocale() === 'en' ? "Status ({$fy})" : "Hali ({$fy})")
                    ->state(function (MemberProfile $record) use ($paidUserIds, $fy): string {
                        if (in_array($record->user_id, $paidUserIds, true)) {
                            return app()->getLocale() === 'en' ? 'Paid' : 'Amelipa';
                        }
                        if ($record->isCoveredForAnnualYear($fy)) {
                            return app()->getLocale() === 'en' ? 'Paid (Covered)' : 'Amelipa (Ndani ya Mwaka)';
                        }
                        return app()->getLocale() === 'en' ? 'Unpaid' : 'Hajalipa';
                    })
                    ->badge()
                    ->color(fn (MemberProfile $record): string => (in_array($record->user_id, $paidUserIds, true) || $record->isCoveredForAnnualYear($fy)) ? 'success' : 'danger'),
            ])
            ->defaultSort('id', 'desc');
    }
}
