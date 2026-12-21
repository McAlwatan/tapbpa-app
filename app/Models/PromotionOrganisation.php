<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionOrganisation extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'brela_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // ORG-07: changing BRELA or BMT number on an approved organisation requires re-approval.
        static::updating(function (self $org) {
            if (
                $org->getOriginal('status') === 'approved'
                && $org->isDirty(['brela_number', 'bmt_number'])
                && ! $org->isDirty('status')
            ) {
                $org->status = 'pending';
                $org->approved_at = null;
                if ($org->isDirty('brela_number')) { $org->brela_verified_at = null; $org->brela_verified_by = null; }
                $org->office_note = 'BRELA/BMT registration number updated — awaiting re-approval.';

                Audit::record('org_reapproval_required', $org->name, $org, [
                    'brela' => ['old' => $org->getOriginal('brela_number'), 'new' => $org->brela_number],
                    'bmt' => ['old' => $org->getOriginal('bmt_number'), 'new' => $org->bmt_number],
                ]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approve(User $by, ?string $note = null): void
    {
        $this->update([
            'status' => 'approved',
            'office_note' => $note,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
            'approved_at' => now(),
        ]);

        Audit::record('org_approved', $this->name, $this, [
            'promoter_id' => $this->user_id,
            'note' => $note,
        ]);
    }

    public function requestCorrection(User $by, string $note): void
    {
        $this->update([
            'status' => 'needs_correction',
            'office_note' => $note,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
            'approved_at' => null,
        ]);

        Audit::record('org_needs_correction', $this->name, $this, [
            'promoter_id' => $this->user_id,
            'note' => $note,
        ]);
    }

    public function reject(User $by, string $reason): void
    {
        $this->update([
            'status' => 'rejected',
            'office_note' => $reason,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
            'approved_at' => null,
        ]);

        Audit::record('org_rejected', $this->name, $this, [
            'promoter_id' => $this->user_id,
            'reason' => $reason,
        ]);
    }

    public function statusLabel(bool $isEn = false): string
    {
        return match ($this->status) {
            'approved' => $isEn ? 'Approved' : 'Imeidhinishwa',
            'needs_correction' => $isEn ? 'Needs Correction' : 'Inahitaji Marekebisho',
            'rejected' => $isEn ? 'Rejected' : 'Imekataliwa',
            default => $isEn ? 'Pending Review' : 'Inasubiri Uhakiki',
        };
    }

    public function brelaVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'brela_verified_by');
    }

    public function markBrelaVerified(User $by): void
    {
        $this->forceFill([
            'brela_verified_at' => now(),
            'brela_verified_by' => $by->id,
        ])->save();

        Audit::record('brela_verified', $this->name . ' (' . $this->brela_number . ')', $this, [
            'promoter_id' => $this->user_id,
            'brela_number' => $this->brela_number,
            'brela_entity_type' => $this->brela_entity_type,
        ], $by);
    }
}
