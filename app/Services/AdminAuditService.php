<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Service de journalisation des actions admin.
 * Masque les champs sensibles avant persistance.
 */
class AdminAuditService
{
    /** @var array<int, string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'api_key',
        'authorization',
    ];

    /**
     * Enregistre une entrée d'audit admin.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(Request $request, array $context = []): void
    {
        $user = $request->user();

        AdminAuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $context['action'] ?? $request->route()?->getName() ?? $request->path(),
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'route_name' => $request->route()?->getName(),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'status_code' => $context['status_code'] ?? null,
            'request_payload' => $this->sanitize($request->except(self::SENSITIVE_KEYS)),
            // Sanitize avant/après pour éviter toute fuite de champs sensibles.
            'before_state' => isset($context['before_state']) && is_array($context['before_state']) ? $this->sanitize($context['before_state']) : ($context['before_state'] ?? null),
            'after_state' => isset($context['after_state']) && is_array($context['after_state']) ? $this->sanitize($context['after_state']) : ($context['after_state'] ?? null),
            'metadata' => $context['metadata'] ?? null,
            'created_at' => now(),
        ]);
    }

    /**
     * Supprime récursivement les champs sensibles des payloads.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitize(array $payload): array
    {
        $clean = [];
        foreach ($payload as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';

                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return Arr::undot(Arr::dot($clean));
    }
}
