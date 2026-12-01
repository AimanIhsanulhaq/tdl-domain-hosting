<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLogger
{
    /**
     * Keys whose values must never be recorded.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'apikey',
        'secret',
        'client_secret',
        'authorization',
        'cookie',
        'session',
        'credential',
        'private_key',
        'secret_key',
    ];

    /**
     * Record a trusted application activity.
     *
     * Database errors are reported and rethrown.
     * Callers must not assume a log was saved if this method fails.
     */
    public function log(
        string $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?int $actorId = null,
    ): ActivityLog {
        $request = app()->bound('request')
            ? request()
            : null;

        try {
            return ActivityLog::create([
                'actor_id' => $actorId ?? Auth::id(),
                'event' => $event,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $this->sanitize($properties),
                'ip_address' => $request?->ip(),
                'user_agent' => $request
                    ? mb_substr(
                        (string) $request->userAgent(),
                        0,
                        2000
                    )
                    : null,
            ]);
        } catch (Throwable $exception) {
            Log::error('Audit log could not be saved.', [
                'event' => $event,
                'exception_class' => $exception::class,
            ]);

            throw $exception;
        }
    }

    /**
     * Remove sensitive values recursively before storing properties.
     */
    private function sanitize(array $properties): array
    {
        $clean = [];

        foreach ($properties as $key => $value) {
            $normalizedKey = strtolower(
                preg_replace('/[^a-zA-Z0-9]/', '', (string) $key)
            );

            if ($this->isSensitiveKey($normalizedKey)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
                continue;
            }

            // Do not serialize arbitrary objects or resources into logs.
            if (is_object($value) || is_resource($value)) {
                $clean[$key] = '[OMITTED]';
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    /**
     * Match sensitive names even when separators or prefixes differ.
     */
    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            $normalizedSensitiveKey = strtolower(
                preg_replace('/[^a-zA-Z0-9]/', '', $sensitiveKey)
            );

            if (
                $key === $normalizedSensitiveKey
                || str_ends_with($key, $normalizedSensitiveKey)
            ) {
                return true;
            }
        }

        return (bool) preg_match(
            '/password|secret|token|api.?key|authorization|cookie|session|credential|private.?key/i',
            $key
        );
    }
}
