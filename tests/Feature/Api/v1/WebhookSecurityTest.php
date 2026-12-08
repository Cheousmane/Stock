<?php

declare(strict_types=1);

// Tests de sécurité des webhooks : validation HTTPS, blocage IP privées, signature HMAC.

use App\Jobs\SendWebhookJob;
use App\Models\Company;
use App\Models\WebhookEndpoint;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->seed([PermissionSeeder::class]);
});

function seedCompanyRolesForWebhook(Company $company): void
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    test()->seed([RoleSeeder::class]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
}

it('rejects webhook endpoints that are not https', function () {
    [$company, $user] = actingAsUser('webhook-http');
    seedCompanyRolesForWebhook($company);
    $user->assignRole('admin');

    $this->postJson('/api/v1/webhook-endpoints', [
        'name' => 'Test',
        'url' => 'http://example.com/webhook',
        'events' => ['invoice.created'],
        'is_active' => true,
    ])->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('rejects webhook endpoints targeting private networks', function () {
    [$company, $user] = actingAsUser('webhook-private');
    seedCompanyRolesForWebhook($company);
    $user->assignRole('admin');

    $this->postJson('/api/v1/webhook-endpoints', [
        'name' => 'Test',
        'url' => 'https://127.0.0.1/webhook',
        'events' => ['invoice.created'],
        'is_active' => true,
    ])->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('signs and sends webhook payload to public https endpoint', function () {
    [$company] = actingAsUser('webhook-send');

    $endpoint = WebhookEndpoint::create([
        'company_id' => $company->id,
        'name' => 'Test',
        'url' => 'https://8.8.8.8/webhook',
        'secret' => 'super-secret',
        'events' => ['invoice.created'],
        'is_active' => true,
    ]);

    Http::fake(['https://8.8.8.8/*' => Http::response(['ok' => true], 200)]);

    $job = new SendWebhookJob($endpoint, 'invoice.created', ['id' => 123]);
    $job->handle();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://8.8.8.8/webhook'
            && $request->hasHeader('X-Webhook-Signature')
            && $request['event'] === 'invoice.created'
            && $request['data']['id'] === 123;
    });
});

it('rejects unsafe webhook urls at job execution time', function () {
    [$company] = actingAsUser('webhook-job-unsafe');

    $endpoint = WebhookEndpoint::create([
        'company_id' => $company->id,
        'name' => 'Test',
        'url' => 'https://8.8.8.8/webhook',
        'secret' => null,
        'events' => ['invoice.created'],
        'is_active' => true,
    ]);

    $endpoint->forceFill(['url' => 'http://127.0.0.1/webhook'])->save();

    $job = new SendWebhookJob($endpoint, 'invoice.created', ['id' => 123]);

    expect(fn () => $job->handle())->toThrow(RuntimeException::class);
});
