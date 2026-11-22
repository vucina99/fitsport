<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records significant admin actions. Message bodies, IPs and secrets are
 * stripped from properties so complaints and contact messages never leak
 * into the audit log.
 */
class ActivityLogger
{
    /** Keys removed from properties at any depth. */
    public const FORBIDDEN_KEYS = [
        'message', 'body', 'note', 'ip', 'ip_address', 'ip_hash', 'password', 'token', 'remember_token',
        'email', 'phone',
    ];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?User $user = null,
    ): ActivityLog {
        $user ??= Auth::user() instanceof User ? Auth::user() : null;

        return ActivityLog::query()->create([
            'user_id' => $user?->getKey(),
            'action' => mb_substr($action, 0, 60),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description !== null ? mb_substr($description, 0, 255) : null,
            'properties' => $this->clean($properties) ?: null,
        ]);
    }

    /**
     * @param  array<mixed>  $properties
     * @return array<mixed>
     */
    private function clean(array $properties): array
    {
        $clean = [];

        foreach ($properties as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::FORBIDDEN_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->clean($value) : $value;
        }

        return $clean;
    }
}
