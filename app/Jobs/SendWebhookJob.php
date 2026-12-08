<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\WebhookEndpoint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Job d'envoi des webhooks sortants.
 *
 * Sécurité/fiabilité :
 * - URL HTTPS obligatoire ;
 * - résolution DNS et blocage des adresses privées/réservées (protection SSRF) ;
 * - pas de redirection HTTP ;
 * - signature HMAC SHA256 quand un secret est configuré ;
 * - tentatives automatiques avec backoff en cas d'échec.
 */
class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 120, 600];

    private const TIMEOUT = 10;

    public function __construct(
        private readonly WebhookEndpoint $endpoint,
        private readonly string $event,
        private readonly array $payload,
    ) {}

    public function handle(): void
    {
        $endpoint = $this->endpoint->fresh();

        if (! $endpoint || ! $endpoint->is_active) {
            return;
        }

        $this->assertSafeUrl($endpoint->url);

        $payload = [
            'event' => $this->event,
            'data' => $this->payload,
            'sent_at' => now()->toIso8601String(),
        ];

        $encodedPayload = json_encode($payload, JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'FacturationStock-Webhook/1.0',
        ];

        if (is_string($endpoint->secret) && $endpoint->secret !== '') {
            $headers['X-Webhook-Signature'] = hash_hmac('sha256', $encodedPayload, $endpoint->secret);
        }

        $response = Http::timeout(self::TIMEOUT)
            ->withoutRedirecting()
            ->withHeaders($headers)
            ->withBody($encodedPayload, 'application/json')
            ->post($endpoint->url);

        if ($response->failed()) {
            Log::warning('Webhook delivery failed', [
                'endpoint_id' => $endpoint->id,
                'company_id' => $endpoint->company_id,
                'event' => $this->event,
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Webhook delivery failed with status '.$response->status());
        }
    }

    private function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if ($scheme !== 'https' || $host === '') {
            throw new RuntimeException('Webhook URL must use HTTPS.');
        }

        $ips = $this->resolveHostIps($host);

        foreach ($ips as $ip) {
            $isPublic = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
            if (! $isPublic) {
                throw new RuntimeException('Webhook URL resolves to a non-public IP address.');
            }
        }
    }

    /** @return array<int, string> */
    private function resolveHostIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $records = dns_get_record($host, DNS_A + DNS_AAAA) ?: [];
        $ips = [];

        foreach ($records as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip) && $ip !== '') {
                $ips[] = $ip;
            }
        }

        if ($ips === []) {
            $resolved = gethostbyname($host);
            if ($resolved !== $host) {
                $ips[] = $resolved;
            }
        }

        if ($ips === []) {
            throw new RuntimeException('Webhook host could not be resolved.');
        }

        return array_values(array_unique($ips));
    }
}
