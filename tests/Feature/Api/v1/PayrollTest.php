<?php

declare(strict_types=1);

namespace Tests\Feature\Api\v1;

use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

function payrollAuth(string $slug = 'acme'): array
{
    $company = Company::factory()->create(['slug' => $slug]);
    $user = User::factory()->create([
        'company_id' => $company->id,
        'email' => "admin@{$slug}.com",
    ]);
    $token = $user->createToken('auth_token')->plainTextToken;

    return [$company, $user, $token];
}

function createEmployee(Company $company, array $attrs = []): Employee
{
    return Employee::create(array_merge([
        'company_id' => $company->id,
        'first_name' => 'Aicha',
        'last_name' => 'SIDIBE',
        'base_salary_xof' => 220000,
        'status' => 'active',
        'contract_type' => 'cdi',
        'payment_method' => 'cash',
    ], $attrs));
}

describe('Payroll', function () {
    it('computes gross and employee deductions from base salary when creating a run', function () {
        [$company, $user, $token] = payrollAuth();
        createEmployee($company, ['base_salary_xof' => 220000]);

        $response = $this->withHeaders([
            'X-Tenant-Slug' => 'acme',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/payroll-runs', [
            'period' => '2026-12',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ]);

        $response->assertStatus(Response::HTTP_CREATED);

        $run = PayrollRun::withoutGlobalScopes()->first();
        expect($run->total_gross_xof)->toBe(220000);
        // INPS salarié retraite 3.6% = 7920 ; AMO salarié 3.06% = 6732 ; ITS (barème annuel) = 31161 ; total 45813
        expect($run->total_deductions_xof)->toBe(45813);
        expect($run->total_net_xof)->toBe(174187);

        $slip = Payslip::withoutGlobalScopes()->first();
        expect($slip)->not->toBeNull();
        expect($slip->base_salary_xof)->toBe(220000);
        expect($slip->gross_salary_xof)->toBe(220000);
        expect($slip->deductions_xof)->toBe(45813);
        expect($slip->net_salary_xof)->toBe(174187);
    });

    it('refuses creating a second run for the same period and company', function () {
        [$company, $user, $token] = payrollAuth();
        createEmployee($company);

        $payload = [
            'period' => '2026-12',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ];

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson('/api/v1/payroll-runs', $payload)
            ->assertStatus(Response::HTTP_CREATED);

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson('/api/v1/payroll-runs', $payload)
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['period']);
    });

    it('locks a paid run from being paid twice', function () {
        [$company, $user, $token] = payrollAuth();
        createEmployee($company, ['base_salary_xof' => 100000]);

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson('/api/v1/payroll-runs', [
                'period' => '2026-12',
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-31',
            ])->assertStatus(Response::HTTP_CREATED);

        $run = PayrollRun::withoutGlobalScopes()->first();

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson("/api/v1/payroll-runs/{$run->id}/pay")
            ->assertStatus(Response::HTTP_OK);

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson("/api/v1/payroll-runs/{$run->id}/pay")
            ->assertStatus(Response::HTTP_OK);

        expect(Payslip::withoutGlobalScopes()->count())->toBe(1);
        expect(\App\Models\Expense::withoutGlobalScopes()->where('metadata->payroll_run_id', $run->id)->count())->toBe(1);
    });

    it('refuses deleting an employee who has payslips', function () {
        [$company, $user, $token] = payrollAuth();
        $employee = createEmployee($company, ['base_salary_xof' => 50000]);

        $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->postJson('/api/v1/payroll-runs', [
                'period' => '2026-12',
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-31',
            ])->assertStatus(Response::HTTP_CREATED);

        $response = $this->withHeaders(['X-Tenant-Slug' => 'acme', 'Authorization' => 'Bearer ' . $token])
            ->deleteJson("/api/v1/employees/{$employee->id}");

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        expect(Employee::withoutGlobalScopes()->whereKey($employee->id)->exists())->toBeTrue();
    });
});
