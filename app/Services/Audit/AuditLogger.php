<?php

namespace App\Services\Audit;

use App\Models\AuditEvent;
use App\Models\ContentVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records important administrative actions. Sensitive values (passwords,
 * tokens, secrets, keys) are redacted before anything is stored.
 */
class AuditLogger
{
    private const SENSITIVE = ['password', 'secret', 'token', 'api_key', 'private_key'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $action,
        ?User $actor = null,
        ?Model $subject = null,
        array $properties = [],
        ?ContentVersion $version = null,
    ): AuditEvent {
        return AuditEvent::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'content_version_id' => $version?->getKey(),
            'properties' => $properties === [] ? null : $this->redact($properties),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $values[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }

    private function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        foreach (self::SENSITIVE as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
