<?php

namespace App\Models;

use App\Enums\MemberStatus;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MemberProfile extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $attributes = ['status' => 'onboarding'];

    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'brela_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MemberDocument::class, 'user_id', 'user_id');
    }

    /** Every member has one profile, created the first time it is needed. */
    public static function forUser(User $user): self
    {
        $profile = static::where('user_id', $user->id)->first();

        if (! $profile) {
            // user_id is protected from mass assignment, so it has to be set directly.
            $profile = new static();
            $profile->user_id = $user->id;
            $profile->save();
        }

        return $profile->setRelation('user', $user);
    }

    /**
     * What still has to be filled in before the application can be sent.
     * Entries are either a field name or "doc:<code>".
     */
    public function missingItems(): array
    {
        $missing = [];

        foreach (['region', 'brela_number'] as $field) {
            if (blank($this->{$field})) {
                $missing[] = $field;
            }
        }

        $uploaded = MemberDocument::where('user_id', $this->user_id)->pluck('document_type_id')->all();

        foreach (DocumentType::forRole($this->user->role)->where('is_required', true)->get() as $type) {
            if (! in_array($type->id, $uploaded, true)) {
                $missing[] = 'doc:' . $type->code;
            }
        }

        return $missing;
    }

    /** Approve the application (marks Approved — awaiting payment; M7 invoice hooks in here). */
    public function approve(User $reviewer, ?string $note = null): void
    {
        $cleanNote = filled($note) ? trim($note) : null;

        $this->forceFill([
            'status' => MemberStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'approved_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        $this->loadMissing('user');
        if ($this->user) {
            Invoice::issueFor($this->user, 'registration');
        }

        Audit::record('application_approved', $cleanNote ?? 'Application approved', $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Send the application back to the applicant with a required correction note. */
    public function requestCorrection(User $reviewer, string $note): void
    {
        $cleanNote = trim($note);

        $this->forceFill([
            'status' => MemberStatus::NeedsCorrection,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        Audit::record('application_needs_correction', $cleanNote, $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Reject the application with a written reason. */
    public function reject(User $reviewer, string $note): void
    {
        $cleanNote = trim($note);

        $this->forceFill([
            'status' => MemberStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $cleanNote,
        ])->save();

        Audit::record('application_rejected', $cleanNote, $this, [
            'applicant_id' => $this->user_id,
            'note' => $cleanNote,
        ], $reviewer);
    }

    /** Full submission and review history for this application from the activity log. */
    public function decisionHistory(): Collection
    {
        return ActivityLog::with('user')
            ->where('subject_type', static::class)
            ->where('subject_id', $this->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function brelaVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'brela_verified_by');
    }

    /** Record that an official verified this applicant's BRELA number on ors.brela.go.tz. */
    public function markBrelaVerified(User $by): void
    {
        $this->forceFill([
            'brela_verified_at' => now(),
            'brela_verified_by' => $by->id,
        ])->save();

        Audit::record('brela_verified', (string) $this->brela_number, $this, [
            'member_user_id' => $this->user_id,
            'brela_number' => $this->brela_number,
            'brela_entity_type' => $this->brela_entity_type,
        ], $by);
    }

    /** ONB-13: Find any other member profiles sharing the exact same BRELA number. */
    public function duplicateBrelaMatches(): Collection
    {
        if (blank($this->brela_number)) {
            return collect();
        }

        return static::with('user:id,name')
            ->where('id', '!=', $this->id)
            ->where('brela_number', trim((string) $this->brela_number))
            ->get();
    }
}
