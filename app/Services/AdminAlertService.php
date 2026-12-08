<?php

declare(strict_types=1);

namespace App\Services;

use App\Notifications\AdminCriticalActionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Envoie des alertes (email + Slack optionnel) lors d'actions admin critiques.
 */
class AdminAlertService
{
    /** @var array<int, string> */
    private const CRITICAL_ROUTE_PREFIXES = [
        'api.v1.admin.companies.destroy',
        'api.v1.admin.companies.suspend',
        'api.v1.admin.companies.activate',
        'api.v1.admin.companies.assign-plan',
        'api.v1.admin.subscriptions.assign',
        'api.v1.admin.subscriptions.renew',
        'api.v1.admin.subscriptions.trial',
        'api.v1.admin.subscriptions.suspend',
        'api.v1.admin.subscriptions.reactivate',
        'api.v1.admin.subscriptions.sync-freeze',
        'api.v1.admin.subscriptions.plans.update',
        'api.v1.admin.users.suspend',
        'api.v1.admin.users.activate',
    ];

    /**
     * Détermine si l'action est critique et envoie les alertes.
     */
    public function notifyIfCritical(Request $request, int $statusCode): void
    {
        if ($statusCode < 200 || $statusCode >= 300) {
            return;
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        $isCritical = collect(self::CRITICAL_ROUTE_PREFIXES)->contains(
            fn (string $prefix) => $routeName === $prefix || str_starts_with($routeName, $prefix)
        );

        if (! $isCritical) {
            return;
        }

        $actor = $request->user();
        $payload = [
            'action' => $routeName,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'actor_id' => $actor?->id,
            'actor_email' => $actor?->email,
            'status_code' => $statusCode,
            'at' => now()->toIso8601String(),
        ];

        $this->sendEmailAlert($payload);
        $this->sendSlackAlert($payload);
    }

    /** @param array<string, mixed> $payload */
    private function sendEmailAlert(array $payload): void
    {
        $emails = array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_ALERT_EMAILS', '')))));

        if ($emails === [] && $payload['actor_email']) {
            // Repli : alerte l'acteur lui-même si aucune liste n'est configurée.
            $emails = [(string) $payload['actor_email']];
        }

        if ($emails === []) {
            return;
        }

        try {
            Notification::route('mail', $emails)->notify(new AdminCriticalActionNotification($payload));
        } catch (\Throwable $e) {
            Log::warning('Échec alerte email admin critique', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string, mixed> $payload */
    private function sendSlackAlert(array $payload): void
    {
        $webhook = (string) env('ADMIN_ALERT_SLACK_WEBHOOK', '');
        if ($webhook === '') {
            return;
        }

        try {
            Http::timeout(5)->post($webhook, [
                'text' => sprintf(
                    ':rotating_light: *Action admin critique* `%s` par %s (%s) depuis %s',
                    $payload['action'],
                    $payload['actor_email'] ?? 'inconnu',
                    $payload['method'].' '.$payload['path'],
                    $payload['ip'] ?? 'IP inconnue'
                ),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Échec alerte Slack admin critique', ['error' => $e->getMessage()]);
        }
    }
}
