<?php

declare(strict_types=1);

// Tests de la gestion des rôles personnalisés (CRUD API, sécurité tenant, permissions).

use App\Models\Company;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->seed([PermissionSeeder::class]);
});

function seedCompanyRoles(Company $company): void
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    test()->seed([RoleSeeder::class]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
}

it('creates a custom role for the tenant', function () {
    [$company, $user] = actingAsUser('roles-api');
    seedCompanyRoles($company);
    $user->assignRole('admin');

    $response = $this->postJson('/api/v1/roles', [
        'name' => 'support',
        'permissions' => ['view_customer', 'view_invoice'],
    ]);

    $response->assertCreated();
    $response->assertJsonFragment(['name' => 'support']);

    $this->assertDatabaseHas('roles', [
        'name' => 'support',
        'company_id' => $company->id,
        'guard_name' => 'web',
    ]);
});

it('updates a custom role and syncs permissions', function () {
    [$company, $user] = actingAsUser('roles-update');
    seedCompanyRoles($company);
    $user->assignRole('admin');

    $role = Role::create([
        'name' => 'support',
        'guard_name' => 'web',
        'company_id' => $company->id,
    ]);
    $role->syncPermissions(['view_customer']);

    $response = $this->putJson("/api/v1/roles/{$role->id}", [
        'name' => 'support-plus',
        'permissions' => ['view_customer', 'view_invoice'],
    ]);

    $response->assertOk();
    $response->assertJsonFragment(['name' => 'support-plus']);
    expect($role->fresh()->hasPermissionTo('view_invoice'))->toBeTrue();
});

it('refuses to delete the admin role', function () {
    [$company, $user] = actingAsUser('roles-admin');
    seedCompanyRoles($company);
    $user->assignRole('admin');

    $adminRole = Role::where('company_id', $company->id)
        ->where('name', 'admin')
        ->firstOrFail();

    $this->deleteJson("/api/v1/roles/{$adminRole->id}")
        ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('refuses to delete a role assigned to users', function () {
    [$company, $user] = actingAsUser('roles-assigned');
    seedCompanyRoles($company);
    $user->assignRole('admin');

    $role = Role::create([
        'name' => 'support',
        'guard_name' => 'web',
        'company_id' => $company->id,
    ]);
    $member = User::factory()->create(['company_id' => $company->id]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    $member->assignRole($role);

    $this->deleteJson("/api/v1/roles/{$role->id}")
        ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('does not allow managing another tenant role', function () {
    [$companyA, $userA] = actingAsUser('roles-a');
    seedCompanyRoles($companyA);
    $userA->assignRole('admin');

    $companyB = Company::factory()->create(['slug' => 'roles-b']);
    seedCompanyRoles($companyB);
    $roleB = Role::where('company_id', $companyB->id)->where('name', 'manager')->firstOrFail();

    $this->deleteJson("/api/v1/roles/{$roleB->id}")
        ->assertStatus(Response::HTTP_NOT_FOUND);
});

it('forbids users without manage_users permission', function () {
    [$company, $user] = actingAsUser('roles-forbidden');
    seedCompanyRoles($company);
    $user->assignRole('employee');

    $this->postJson('/api/v1/roles', [
        'name' => 'support',
        'permissions' => ['view_customer'],
    ])->assertStatus(Response::HTTP_FORBIDDEN);
});
