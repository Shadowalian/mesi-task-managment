<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Branch::class);

        $branches = Branch::query()
            ->with('manager')
            ->when($request->boolean('with_trashed'), fn ($q) => $q->withTrashed())
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")->orWhereLike('code', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return BranchResource::collection($branches);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Branch::class);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:office,workshop'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $branch = Branch::query()->create($data);

        return BranchResource::make($branch->load('manager'))->response()->setStatusCode(201);
    }

    public function show(Branch $branch)
    {
        $this->authorize('view', $branch);

        return BranchResource::make($branch->load('manager'));
    }

    public function update(Request $request, Branch $branch)
    {
        $this->authorize('update', $branch);

        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:20', Rule::unique('branches', 'code')->whereNull('deleted_at')->ignore($branch->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:office,workshop'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'manager_user_id' => ['nullable', 'exists:users,id'],
        ]);

        // Keep the central branch code stable.
        if ($branch->isCentral()) {
            unset($data['code'], $data['is_central']);
        }

        $branch->update($data);

        return BranchResource::make($branch->load('manager'));
    }

    public function destroy(Branch $branch)
    {
        $this->authorize('delete', $branch);

        if ($branch->isCentral()) {
            return response()->json([
                'message' => 'The central branch cannot be deleted.',
            ], 403);
        }

        // Free the unique code so a new location can reuse it after soft-delete.
        $suffix = '__d'.$branch->id;
        $base = substr($branch->code, 0, max(1, 20 - strlen($suffix)));

        $branch->forceFill([
            'is_active' => false,
            'code' => $base.$suffix,
        ])->save();

        $branch->delete();

        return response()->json(['message' => 'Branch deleted.']);
    }
}
