<?php

namespace App\Models;

use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
