<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\PayrollCalculator;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class PayrollController extends Controller
{
    // ---------- Employees ----------
    public function index(Request $request): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();
        $employees = Employee::where('company_id', $companyId)
            ->orderBy('last_name')
            ->get();

        return response()->json(['data' => $employees], Response::HTTP_OK);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'contract_type' => ['nullable', 'string', 'in:cdi,cdd,stage,freelance'],
            'hire_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:hire_date'],
            'base_salary_xof' => ['required', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:bank,cash,mobile_money'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,suspended,terminated'],
        ]);

        $employee = Employee::create(array_merge($validated, ['company_id' => $companyId]));

        return response()->json(['data' => $employee], Response::HTTP_CREATED);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json(['data' => $employee], Response::HTTP_OK);
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'contract_type' => ['nullable', 'string', 'in:cdi,cdd,stage,freelance'],
            'hire_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'base_salary_xof' => ['sometimes', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:bank,cash,mobile_money'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,suspended,terminated'],
        ]);

        $employee->update($validated);

        return response()->json(['data' => $employee->fresh()], Response::HTTP_OK);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        if ($employee->payslips()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer cet employé car il possède des bulletins de paie. Conservez son historique.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $employee->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    // ---------- Payroll runs ----------
    public function runsIndex(): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();
        $runs = PayrollRun::where('company_id', $companyId)
            ->withCount('payslips')
            ->orderByDesc('period')
            ->get();

        return response()->json(['data' => $runs], Response::HTTP_OK);
    }

    public function runsStore(Request $request): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();
        $validated = $request->validate([
            'period' => [
                'required',
                'string',
                'regex:/^\d{4}-\d{2}$/',
                Rule::unique('payroll_runs', 'period')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'period.unique' => 'Une période de paie existe déjà pour ce mois.',
        ]);

        $run = PayrollRun::create([
            'company_id' => $companyId,
            'period' => $validated['period'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'status' => 'draft',
            'created_by' => $request->user()?->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Génère un bulletin pour chaque employé actif.
        $employees = Employee::where('company_id', $companyId)
            ->where('status', 'active')
            ->get();

        $totalGross = 0;
        $totalNet = 0;
        $totalDeductions = 0;

        foreach ($employees as $employee) {
            $gross = (int) $employee->base_salary_xof;
            $calc = PayrollCalculator::calculate($gross);

            Payslip::create([
                'company_id' => $companyId,
                'payroll_run_id' => $run->id,
                'employee_id' => $employee->id,
                'base_salary_xof' => $employee->base_salary_xof,
                'gross_salary_xof' => $calc['gross_xof'],
                'deductions_xof' => $calc['deductions_xof'],
                'net_salary_xof' => $calc['net_xof'],
                'lines' => $calc['lines'],
                'status' => 'draft',
            ]);

            $totalGross += $calc['gross_xof'];
            $totalNet += $calc['net_xof'];
            $totalDeductions += $calc['deductions_xof'];
        }

        $run->update([
            'total_gross_xof' => $totalGross,
            'total_net_xof' => $totalNet,
            'total_deductions_xof' => $totalDeductions,
        ]);

        return response()->json(['data' => $run->fresh(['payslips.employee'])], Response::HTTP_CREATED);
    }

    public function runsShow(int $payrollRun): JsonResponse
    {
        $run = PayrollRun::withoutGlobalScopes()
            ->where('company_id', TenantContext::getCompanyId())
            ->findOrFail($payrollRun);

        return response()->json(['data' => $run->load(['payslips.employee'])], Response::HTTP_OK);
    }

    public function runsValidate(int $payrollRun): JsonResponse
    {
        $run = PayrollRun::withoutGlobalScopes()
            ->where('company_id', TenantContext::getCompanyId())
            ->findOrFail($payrollRun);

        if ($run->status !== 'draft') {
            return response()->json(['message' => 'Cette paie a déjà été validée.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $run->update([
            'status' => 'validated',
            'validated_at' => now(),
        ]);

        return response()->json(['data' => $run->fresh()], Response::HTTP_OK);
    }

    public function runsDestroy(int $payrollRun): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();
        $run = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->findOrFail($payrollRun);

        if ($run->status === 'paid') {
            return response()->json([
                'message' => 'Impossible de supprimer une paie déjà payée.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($run->payslips()->whereNotNull('expense_id')->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette paie car des bulletins sont liés à des dépenses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $run->payslips()->delete();
        $run->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function runsPay(int $payrollRun): JsonResponse
    {
        $companyId = TenantContext::getCompanyId();

        $run = DB::transaction(function () use ($payrollRun, $companyId) {
            $run = PayrollRun::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->findOrFail($payrollRun);

            if ($run->status === 'paid') {
                return $run->load(['payslips.employee']);
            }

            if (! in_array($run->status, ['draft', 'validated'], true)) {
                abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Cette paie ne peut pas être payée.');
            }

            foreach ($run->payslips as $payslip) {
                // Idempotence: skip payslips already paid/linked.
                if ($payslip->status === 'paid' || $payslip->expense_id) {
                    continue;
                }

                $lines = collect($payslip->lines ?? []);
                $gross = (int) $payslip->gross_salary_xof;
                $net = (int) $payslip->net_salary_xof;
                $its = (int) $lines->firstWhere('key', 'its')['amount_xof'] ?? 0;
                $employeeContrib = (int) $lines->where('side', 'employee')->where('type', 'deduction')->where('key', '!=', 'its')->sum('amount_xof');
                $employerContrib = (int) $lines->where('side', 'employer')->where('type', 'contribution')->sum('amount_xof');
                $socialDebt = $employeeContrib + $employerContrib;

                // Actual cash disbursement to employee = net only.
                $expense = Expense::create([
                    'company_id' => $companyId,
                    'description' => 'Salaire net ' . ($payslip->employee?->fullName() ?? 'Employé') . ' — ' . $run->period,
                    'category' => 'salaire',
                    'amount' => $net,
                    'date' => $run->period_end,
                    'created_by' => request()->user()?->id,
                    'metadata' => [
                        'payroll_run_id' => $run->id,
                        'payslip_id' => $payslip->id,
                        'gross_xof' => $gross,
                        'net_xof' => $net,
                        'employee_contributions_xof' => $employeeContrib,
                        'employer_contributions_xof' => $employerContrib,
                        'its_xof' => $its,
                    ],
                ]);

                $payslip->update(['status' => 'paid', 'expense_id' => $expense->id]);

                $salaryAccount = AccountingAccount::firstOrCreate(
                    ['company_id' => $companyId, 'code' => '641'],
                    ['name' => 'Charges de personnel (salaires bruts)', 'type' => 'expense', 'is_active' => true]
                );
                $socialChargeAccount = AccountingAccount::firstOrCreate(
                    ['company_id' => $companyId, 'code' => '645'],
                    ['name' => 'Charges sociales (part employeur)', 'type' => 'expense', 'is_active' => true]
                );
                $bankAccount = AccountingAccount::firstOrCreate(
                    ['company_id' => $companyId, 'code' => '521'],
                    ['name' => 'Banque', 'type' => 'asset', 'is_active' => true]
                );
                $socialDebtAccount = AccountingAccount::firstOrCreate(
                    ['company_id' => $companyId, 'code' => '431'],
                    ['name' => 'Organismes sociaux à payer (INPS/AMO/ANPE)', 'type' => 'liability', 'is_active' => true]
                );
                $taxDebtAccount = AccountingAccount::firstOrCreate(
                    ['company_id' => $companyId, 'code' => '447'],
                    ['name' => 'Impôts à payer (ITS)', 'type' => 'liability', 'is_active' => true]
                );

                $label = 'Salaire ' . ($payslip->employee?->fullName() ?? 'Employé') . ' — ' . $run->period;

                // Gross salary expense
                AccountingEntry::create([
                    'company_id' => $companyId,
                    'account_id' => $salaryAccount->id,
                    'entry_type' => 'debit',
                    'amount_xof' => $gross,
                    'entry_date' => $run->period_end,
                    'description' => $label . ' (brut)',
                    'reference_type' => Payslip::class,
                    'reference_id' => $payslip->id,
                ]);

                // Employer social charges
                if ($employerContrib > 0) {
                    AccountingEntry::create([
                        'company_id' => $companyId,
                        'account_id' => $socialChargeAccount->id,
                        'entry_type' => 'debit',
                        'amount_xof' => $employerContrib,
                        'entry_date' => $run->period_end,
                        'description' => $label . ' (charges patronales)',
                        'reference_type' => Payslip::class,
                        'reference_id' => $payslip->id,
                    ]);
                }

                // Net paid to employee
                AccountingEntry::create([
                    'company_id' => $companyId,
                    'account_id' => $bankAccount->id,
                    'entry_type' => 'credit',
                    'amount_xof' => $net,
                    'entry_date' => $run->period_end,
                    'description' => $label . ' (net versé)',
                    'reference_type' => Payslip::class,
                    'reference_id' => $payslip->id,
                ]);

                // Social debts to remit (employee withheld + employer share)
                if ($socialDebt > 0) {
                    AccountingEntry::create([
                        'company_id' => $companyId,
                        'account_id' => $socialDebtAccount->id,
                        'entry_type' => 'credit',
                        'amount_xof' => $socialDebt,
                        'entry_date' => $run->period_end,
                        'description' => $label . ' (cotisations sociales à reverser)',
                        'reference_type' => Payslip::class,
                        'reference_id' => $payslip->id,
                    ]);
                }

                // ITS tax debt to remit
                if ($its > 0) {
                    AccountingEntry::create([
                        'company_id' => $companyId,
                        'account_id' => $taxDebtAccount->id,
                        'entry_type' => 'credit',
                        'amount_xof' => $its,
                        'entry_date' => $run->period_end,
                        'description' => $label . ' (ITS à reverser)',
                        'reference_type' => Payslip::class,
                        'reference_id' => $payslip->id,
                    ]);
                }
            }

            $run->update([
                'status' => 'paid',
                'paid_at' => $run->paid_at ?? now(),
            ]);
            $run->payslips()->where('status', '!=', 'paid')->update(['status' => 'paid']);

            return $run->fresh(['payslips.employee']);
        });

        return response()->json(['data' => $run], Response::HTTP_OK);
    }
}
