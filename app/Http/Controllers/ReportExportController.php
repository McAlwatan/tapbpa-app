<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Remittance;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** M14 (LST-04 / INT-05): CSV / Excel-compatible exports for Office financial & pass-on reports. */
class ReportExportController extends Controller
{
    public function paymentsCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->role->canViewPayments() ?? false, 403);

        $filename = 'tapbpa-payments-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Invoice Ref', 'Receipt No', 'Member', 'Type', 'Financial Year',
                'Status', 'Total TZS', 'USD Amount', 'FX Rate', 'TAPBPA Share',
                'BMT Share', 'Boxers Assoc Share', 'Paid At', 'Created At',
            ]);

            Invoice::with(['user:id,name', 'lines', 'feeType'])
                ->latest('created_at')
                ->chunk(200, function ($invoices) use ($out) {
                    foreach ($invoices as $inv) {
                        $b = $inv->receiverBreakdown();
                        fputcsv($out, [
                            $inv->reference,
                            $inv->receipt_number ?? '',
                            $inv->user?->name ?? '',
                            $inv->invoice_type,
                            $inv->financial_year ?? '',
                            $inv->status->value,
                            $inv->amount,
                            $inv->amount_usd ?? '',
                            $inv->exchange_rate_usd ?? '',
                            $b['tapbpa'] ?? 0,
                            $b['bmt'] ?? 0,
                            $b['boxers_association'] ?? 0,
                            $inv->paid_at?->toDateTimeString() ?? '',
                            $inv->created_at?->toDateTimeString() ?? '',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function passOnCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->role->canViewPayments() ?? false, 403);

        $filename = 'tapbpa-pass-on-report-' . now()->format('Ymd') . '.csv';
        $summary = Remittance::summaryByReceiver(true);

        return response()->streamDownload(function () use ($summary) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Receiver', 'Collected (TZS)', 'Passed On (TZS)', 'Balance Owed (TZS)']);
            foreach ($summary as $row) {
                fputcsv($out, [$row['label'], $row['collected'], $row['remitted'], $row['balance']]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Remittance Ledger', 'Receiver', 'Period', 'Amount (TZS)', 'Date', 'Bank Ref']);
            foreach (Remittance::latest('remitted_on')->get() as $rem) {
                fputcsv($out, [
                    $rem->id,
                    $rem->receiverLabel(true),
                    $rem->period_label,
                    $rem->amount,
                    $rem->remitted_on?->toDateString(),
                    $rem->bank_reference,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
