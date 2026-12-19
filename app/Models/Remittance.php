<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** M11 (REM / BMT): Money collected by TAPBPA for BMT or Boxers' Association and passed on. */
class Remittance extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'remitted_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $rem) {
            Audit::record('remittance_recorded', strtoupper($rem->receiver) . ' · ' . number_format($rem->amount) . ' TZS', $rem, [
                'receiver' => $rem->receiver,
                'period' => $rem->period_label,
                'amount' => $rem->amount,
                'bank_reference' => $rem->bank_reference,
            ]);
        });
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function receiverLabel(bool $isEn = false): string
    {
        return match ($this->receiver) {
            'bmt' => 'BMT (Baraza la Michezo la Taifa)',
            'boxers_association' => $isEn ? "Boxers' Association" : 'Chama cha Wapiganaji',
            default => strtoupper((string) $this->receiver),
        };
    }

    /**
     * REM: Compute live Collected vs. Passed On vs. Balance Owed for BMT & Boxers' Association.
     *
     * @return array<string, array{label: string, collected: int, remitted: int, balance: int}>
     */
    public static function summaryByReceiver(bool $isEn = false): array
    {
        $receivers = [
            'bmt' => 'BMT (Baraza la Michezo la Taifa)',
            'boxers_association' => $isEn ? "Boxers' Association (Chama cha Wapiganaji)" : 'Chama cha Wapiganaji (Boxers Levy)',
        ];

        $collectedRows = DB::table('invoice_lines')
            ->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->where('invoices.status', InvoiceStatus::Paid->value)
            ->whereIn('invoice_lines.receiver', array_keys($receivers))
            ->select('invoice_lines.receiver', DB::raw('SUM(invoice_lines.line_total) as total'))
            ->groupBy('invoice_lines.receiver')
            ->pluck('total', 'receiver');

        $remittedRows = static::query()
            ->select('receiver', DB::raw('SUM(amount) as total'))
            ->groupBy('receiver')
            ->pluck('total', 'receiver');

        $out = [];
        foreach ($receivers as $key => $label) {
            $collected = (int) ($collectedRows[$key] ?? 0);
            $remitted = (int) ($remittedRows[$key] ?? 0);
            $out[$key] = [
                'label' => $label,
                'collected' => $collected,
                'remitted' => $remitted,
                'balance' => $collected - $remitted,
            ];
        }

        return $out;
    }
}
