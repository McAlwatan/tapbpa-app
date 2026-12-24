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
 * ANN-01 / ANN-09: Issue July 1 annual invoices (TAPBPA 30,000 + BMT 100,000 on one multi-line invoice)
 * for all active Promoters and Agents. Supports --date=YYYY-MM-DD for testing any financial year.
 */
class IssueAnnualInvoices extends Command
{
    protected $signature = 'tapbpa:issue-annual-invoices {--date= : Run as of YYYY-MM-DD (ANN-09)}';

    protected $description = 'Issue annual TAPBPA + BMT invoices for all active promoters and agents for the financial year.';

    public function handle(): int
    {
        $asOf = $this->option('date')
            ? CarbonImmutable::parse((string) $this->option('date'))
            : CarbonImmutable::now();

        $fy = FinancialYear::forDate($asOf);
        $tapbpaFee = FeeType::amountFor('annual_tapbpa') ?? 30000;
        $bmtFee = FeeType::amountFor('annual_bmt') ?? 100000;

        $profiles = MemberProfile::query()
            ->with('user')
            ->where('status', MemberStatus::Active->value)
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->whereIn('role', [Role::Promoter->value, Role::Agent->value]))
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($profiles as $profile) {
            $user = $profile->user;
            if (! $user) {
                continue;
            }

            $exists = Invoice::where('user_id', $user->id)
                ->where('invoice_type', 'annual')
                ->where('financial_year', $fy)
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->exists();

            if ($exists || $profile->isCoveredForAnnualYear($fy)) {
                $skipped++;
                continue;
            }

            $invoice = Invoice::issueMultiLine($user, [
                [
                    'fee_code' => 'annual_tapbpa',
                    'description' => "TAPBPA Annual Subscription ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $tapbpaFee,
                    'receiver' => 'tapbpa',
                ],
                [
                    'fee_code' => 'annual_bmt',
                    'description' => "BMT Annual Subscription ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $bmtFee,
                    'receiver' => 'bmt',
                ],
            ], "Annual Subscriptions for Financial Year {$fy}", $asOf->addDays(30));

            $invoice->forceFill([
                'invoice_type' => 'annual',
                'financial_year' => $fy,
            ])->save();

            $created++;
        }

        $this->info("Financial Year {$fy}: issued {$created} annual invoice(s), skipped {$skipped} existing.");

        return self::SUCCESS;
    }
}
