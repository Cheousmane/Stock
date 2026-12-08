<?php

declare(strict_types=1);

// Tests des protections admin : 2FA super-admin, confirmation mot de passe, audit, abilities token.

use App\Models\AdminAuditLog;
use App\Models\Company;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Services\TwoFactorService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpFoundation\Response;

function createSuperAdmin(array $userOverrides = [], string $companySlug = 'super-co'): array
{
    $company = Company::factory()->create(['slug' => $companySlug]);
    $user = User::factory()->create(array_merge([
        'company_id' => $company->id,
        'email' => 'super@admin.com',
        'password' => Hash::make('Password123!'),
        'is_super_admin' => true,
        'is_active' => true,
    ], $userOverrides));

    return [$company, $user];
}

it('requires 2FA challenge for super admin login', function () {
    Notification::fake();
    [, $user] = createSuperAdmin();

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ]);

    $response->assertOk()
        ->assertJsonPath('requires_2fa', true)
        ->assertJsonStructure(['requires_2fa', 'challenge_token', 'message']);

    Notification::assertSentTo($user, TwoFactorCodeNotification::class);
});

it('verifies 2FA code and issues admin token', function () {
    Notification::fake();
    [, $user] = createSuperAdmin(['email' => 'super2@admin.com']);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertOk();

    $code = null;
    Notification::assertSentTo($user, TwoFactorCodeNotification::class, function ($notification) use (&$code) {
        $ref = new ReflectionClass($notification);
        $prop = $ref->getProperty('code');
        $prop->setAccessible(true);
        $code = $prop->getValue($notification);

        return true;
    });

    $verify = $this->withHeader('Authorization', 'Bearer '.$login->json('challenge_token'))
        ->postJson('/api/v1/auth/2fa/verify', ['code' => $code]);

    $verify->assertOk()
        ->assertJsonStructure(['user', 'access_token', 'token_type']);

    $token = $verify->json('access_token');
    $adminUser = User::find($user->id);
    $plain = $adminUser->tokens()->latest()->first();
    expect($plain->abilities)->toContain('admin:access');
});

it('requires password confirmation for sensitive admin actions', function () {
    [$company, $user] = createSuperAdmin(['email' => 'super3@admin.com'], 'super3');
    $token = $user->createToken('admin_token', ['admin:access'])->plainTextToken;

    $target = Company::factory()->create(['slug' => 'target-co']);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson("/api/v1/admin/companies/{$target->id}/suspend", []);

    $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('logs admin actions in dedicated audit log', function () {
    [$company, $user] = createSuperAdmin(['email' => 'super4@admin.com'], 'super4');
    $token = $user->createToken('admin_token', ['admin:access'])->plainTextToken;

    $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/v1/admin/dashboard')->assertOk();

    expect(AdminAuditLog::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('rejects admin token without admin:access ability', function () {
    [$company, $user] = createSuperAdmin(['email' => 'super5@admin.com'], 'super5');
    $user->tokens()->delete();
    $token = $user->createToken('auth_token', ['basic'])->plainTextToken;

    $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/v1/admin/dashboard')->assertStatus(Response::HTTP_FORBIDDEN);
});

it('sets up and confirms TOTP for super admin', function () {
    [$company, $user] = createSuperAdmin(['email' => 'totp@admin.com'], 'totp-co');
    $token = $user->createToken('admin_token', ['admin:access'])->plainTextToken;

    $setup = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/2fa/totp/setup')->assertOk()->json();

    expect($setup)->toHaveKeys(['secret', 'otpauth_url']);

    $svc = app(TwoFactorService::class);
    $code = (new ReflectionMethod($svc, 'totpAt'))->invoke($svc, $setup['secret'], (int) floor(time() / 30));

    $confirm = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/2fa/totp/confirm', ['code' => $code]);

    $confirm->assertOk()->assertJsonStructure(['message', 'recovery_codes']);
    expect($confirm->json('recovery_codes'))->toHaveCount(8);
});
