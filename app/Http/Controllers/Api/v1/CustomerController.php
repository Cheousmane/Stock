<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Actions\Customer\CreateCustomerAction;
use App\Actions\Customer\UpdateCustomerAction;
use App\DTOs\CustomerDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $perPage = min((int) $request->input('per_page', 15), 100);
        $query = Customer::query()->withMax('invoices as last_invoice_at', 'created_at');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active') === '1');
        }

        $balance = $request->input('balance');
        if ($balance === 'due') {
            $query->where('balance_xof', '>', 0);
        } elseif ($balance === 'settled') {
            $query->where('balance_xof', '<=', 0);
        }

        $sortBy = (string) $request->input('sort_by', 'name');
        $sortOrder = strtolower((string) $request->input('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'email', 'phone', 'city', 'balance_xof', 'is_active', 'created_at', 'last_invoice_at'];
        if (!in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'name';
        }

        $query->orderBy($sortBy, $sortOrder);

        return CustomerResource::collection($query->paginate($perPage))->response();
    }

    public function store(CustomerRequest $request, CreateCustomerAction $action): JsonResponse
    {
        $this->authorize('create', Customer::class);
        $dto = CustomerDTO::fromArray($request->validated());
        $customer = $action->execute($dto);

        return response()->json(new CustomerResource($customer), Response::HTTP_CREATED);
    }

    public function show(Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);

        return response()->json(new CustomerResource($customer), Response::HTTP_OK);
    }

    public function update(CustomerRequest $request, Customer $customer, UpdateCustomerAction $action): JsonResponse
    {
        $this->authorize('update', $customer);
        $dto = CustomerDTO::fromArray($request->validated());
        $customer = $action->execute($customer, $dto);

        return response()->json(new CustomerResource($customer), Response::HTTP_OK);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->authorize('delete', $customer);

        $hasHistory = ((int) $customer->balance_xof) > 0 || $customer->invoices()->exists();
        if ($hasHistory) {
            $customer->update(['is_active' => false]);

            return response()->json(['archived' => true], Response::HTTP_OK);
        }

        $customer->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $this->authorize('delete_customer');
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => ['integer', Rule::exists('customers', 'id')->where('company_id', TenantContext::getCompanyId())],
        ]);

        $deleted = 0;
        $archived = 0;
        foreach (Customer::whereIn('id', $validated['ids'])->get() as $customer) {
            $hasHistory = ((int) $customer->balance_xof) > 0 || $customer->invoices()->exists();
            if ($hasHistory) {
                $customer->update(['is_active' => false]);
                $archived++;
            } else {
                $customer->delete();
                $deleted++;
            }
        }

        return response()->json(['deleted' => $deleted, 'archived' => $archived], Response::HTTP_OK);
    }
}
