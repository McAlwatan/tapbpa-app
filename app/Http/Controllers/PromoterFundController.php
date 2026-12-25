<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\Role;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Support\FinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromoterFundController extends Controller
{
    public function startPayment(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === Role::Promoter, 403);

        $fy = FinancialYear::forDate();

        $invoice = Invoice::where('user_id', $user->id)
            ->where('invoice_type', 'promoter_fund')
            ->where('financial_year', $fy)
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->latest('id')
            ->first();

        if (! $invoice) {
            $amount = FeeType::amountFor('promoter_fund') ?? 1000000;
            $invoice = Invoice::issueMultiLine($user, [
                [
                    'fee_code' => 'promoter_fund',
                    'description' => "Mfuko wa Mapromota / Promoter Fund ({$fy})",
                    'quantity' => 1,
                    'unit_amount' => $amount,
                    'receiver' => 'tapbpa',
                ],
            ], "Promoter Fund (Mfuko wa Mapromota) — {$fy}", now()->addDays(30));

            $invoice->forceFill([
                'invoice_type' => 'promoter_fund',
                'financial_year' => $fy,
            ])->save();
        }

        return redirect()->route('invoices.show', $invoice);
    }
}
