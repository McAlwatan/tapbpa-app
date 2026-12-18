<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_amount' => 'integer',
            'line_total' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function receiverLabel(bool $isEn = false): string
    {
        return match ($this->receiver) {
            'bmt' => 'BMT (Baraza la Michezo)',
            'boxers_association' => $isEn ? "Boxers' Association" : 'Chama cha Wapiganaji',
            default => 'TAPBPA',
        };
    }
}
