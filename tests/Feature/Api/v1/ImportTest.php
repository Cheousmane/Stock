<?php

declare(strict_types=1);

// Tests d'import CSV/XLSX des produits et clients (création, upsert, validation, auth).

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    $this->seed([PermissionSeeder::class]);
});

function seedCompanyRolesForImport(Company $company): void
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    test()->seed([RoleSeeder::class]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
}

it('imports products csv and upserts by sku', function () {
    [$company, $user] = actingAsUser('import-products');
    seedCompanyRolesForImport($company);
    $user->assignRole('admin');

    Product::factory()->create([
        'company_id' => $company->id,
        'sku' => 'SKU-001',
        'name' => 'Old Name',
        'price' => 1000,
    ]);

    $csv = implode("\n", [
        'name,sku,price_xof,quantity,min_stock',
        'Old Name Updated,SKU-001,1500,10,2',
        'New Product,SKU-002,2500,5,1',
    ]);

    $file = UploadedFile::fake()->createWithContent('products.csv', $csv);

    $response = $this->postJson('/api/v1/imports/products', ['file' => $file]);

    $response->assertOk();
    $response->assertJsonPath('created', 1);
    $response->assertJsonPath('updated', 1);

    $this->assertDatabaseHas('products', [
        'company_id' => $company->id,
        'sku' => 'SKU-001',
        'name' => 'Old Name Updated',
    ]);
    $this->assertDatabaseHas('products', [
        'company_id' => $company->id,
        'sku' => 'SKU-002',
        'name' => 'New Product',
    ]);
});

it('imports customers csv and upserts by email', function () {
    [$company, $user] = actingAsUser('import-customers');
    seedCompanyRolesForImport($company);
    $user->assignRole('admin');

    Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'client@example.com',
        'name' => 'Old Client',
    ]);

    $csv = implode("\n", [
        'name,email,phone,city',
        'Client Updated,client@example.com,770000000,Dakar',
        'New Client,new@example.com,771111111,Thies',
    ]);

    $file = UploadedFile::fake()->createWithContent('customers.csv', $csv);

    $response = $this->postJson('/api/v1/imports/customers', ['file' => $file]);

    $response->assertOk();
    $response->assertJsonPath('created', 1);
    $response->assertJsonPath('updated', 1);

    $this->assertDatabaseHas('customers', [
        'company_id' => $company->id,
        'email' => 'client@example.com',
        'name' => 'Client Updated',
    ]);
    $this->assertDatabaseHas('customers', [
        'company_id' => $company->id,
        'email' => 'new@example.com',
    ]);
});

it('rejects invalid import file type', function () {
    [$company, $user] = actingAsUser('import-invalid');
    seedCompanyRolesForImport($company);
    $user->assignRole('admin');

    $file = UploadedFile::fake()->create('products.pdf', 10, 'application/pdf');

    $this->postJson('/api/v1/imports/products', ['file' => $file])
        ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
});

it('requires authentication for import', function () {
    $file = UploadedFile::fake()->createWithContent('products.csv', "name,sku,price_xof\nA,SKU,1000");

    $this->postJson('/api/v1/imports/products', ['file' => $file])
        ->assertUnauthorized();
});
