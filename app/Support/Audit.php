<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public static function record(
        string $action,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?Authenticatable $user = null,
    ): void {
        try {
            ActivityLog::create([
                'user_id' => ($user ?? auth()->user())?->getAuthIdentifier(),
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
