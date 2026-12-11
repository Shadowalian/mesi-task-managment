<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Branch;
use App\Models\Customer;
use App\Support\BranchContext;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request, BranchContext $branchContext)
    {
        $this->authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->with(['branch', 'creator'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('code', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%");
            }))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return CustomerResource::collection($customers);
    }

    public function store(Request $request, BranchContext $branchContext)
    {
        $this->authorize('create', Customer::class);

        $data = $request->validate([
            'branch_id' => ['sometimes', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:50', 'unique:customers,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:individual,company'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $preferredBranchId = isset($data['branch_id'])
            ? (int) $data['branch_id']
            : $branchContext->resolve(
                $request->user()->branch_id !== null ? (int) $request->user()->branch_id : null
            );

        $data['branch_id'] = Branch::resolveForCreate($preferredBranchId)->id;
        $data['created_by'] = $request->user()->id;

        $customer = Customer::query()->create($data);

        return CustomerResource::make($customer->load(['branch', 'creator']))->response()->setStatusCode(201);
    }

    public function show(Customer $customer)
    {
        $this->authorize('view', $customer);

        return CustomerResource::make($customer->load(['branch', 'creator']));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorize('update', $customer);

        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', 'unique:customers,code,'.$customer->id],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:individual,company'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $customer->update($data);

        return CustomerResource::make($customer->load(['branch', 'creator']));
    }

    public function destroy(Customer $customer)
    {
        $this->authorize('delete', $customer);

        $customer->delete();

        return response()->json(['message' => 'Customer deleted.']);
    }

    public function orders(Request $request, Customer $customer)
    {
        $this->authorize('view', $customer);

        $orders = $customer->orders()
            ->with(['branch', 'creator'])
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return \App\Http\Resources\OrderResource::collection($orders);
    }
}
