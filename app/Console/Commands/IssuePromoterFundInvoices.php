<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\MemberProfile;
use App\Support\FinancialYear;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Issues the annual Promoter Fund (Mfuko wa Mapromota — starting at TZS 1,000,000/yr)
 * for all active Promoters ONLY (Agents are excluded).
 */
class IssuePromoterFundInvoices extends Command
{
    protected $signature = 'tapbpa:issue-promoter-fund {--date= : Run as of YYYY-MM-DD}';

    protected $description = 'Issue annual Promoter Fund (Mfuko — 1,000,000 TZS) invoices for all active promoters.';

    public function handle(): int
    {
        $asOf = $this->option('date')
            ? CarbonImmutable::parse((string) $this->option('date'))
            : FinancialYear::today();

        $fy = FinancialYear::forDate($asOf);
        $amount = FeeType::amountFor('promoter_fund') ?? 1000000;

        $profiles = MemberProfile::query()
            ->with('user')
            ->where('status', MemberStatus::Active->value)
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', Role::Promoter->value))
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($profiles as $profile) {
            $user = $profile->user;
            if (! $user) {
                continue;
            }

            $exists = Invoice::where('user_id', $user->id)
                ->where('invoice_type', 'promoter_fund')
                ->where('financial_year', $fy)
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $invoice = Invoice::issueMultiLine($user, [
                [
                    'fee_code' => 'promoter_fund',
                    'description' => "Mfuko wa Mapromota / Promoter Fund ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $amount,
                    'receiver' => 'tapbpa',
                ],
            ], "Promoter Fund (Mfuko wa Mapromota) — {$fy}", $asOf->addDays(30));

            $invoice->forceFill([
                'invoice_type' => 'promoter_fund',
                'financial_year' => $fy,
            ])->save();

            $created++;
        }

        $this->info("Promoter Fund {$fy}: issued {$created} invoice(s), skipped {$skipped} existing.");

        return self::SUCCESS;
    }
}
