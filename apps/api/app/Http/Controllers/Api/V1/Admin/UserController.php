<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with(['branch', 'branches', 'roles'])
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%");
            }))
            ->when($request->filled('branch_id'), function ($q) use ($request) {
                $branchId = $request->integer('branch_id');
                $q->where(function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId)
                        ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId));
                });
            })
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->string('role')->toString())))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return UserResource::collection($users);
    }

    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'branch_ids' => ['sometimes', 'array', 'min:1'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $branchIds = $this->resolveBranchIds($data);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'branch_id' => $data['branch_id'] ?? ($branchIds[0] ?? null),
            'is_active' => $data['is_active'] ?? true,
        ]);

        if (! empty($data['roles'])) {
            $user->syncRoles($data['roles']);
        }

        if ($branchIds !== []) {
            $user->syncAssignedBranches($branchIds, $user->branch_id !== null ? (int) $user->branch_id : null);
        }

        return UserResource::make($user->load(['branch', 'branches', 'roles']))->response()->setStatusCode(201);
    }

    public function show(User $user)
    {
        $this->authorize('view', $user);

        return UserResource::make($user->load(['branch', 'branches', 'roles', 'permissions']));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,'.$user->id],
            'password' => ['sometimes', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'branch_ids' => ['sometimes', 'array', 'min:1'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $roles = $data['roles'] ?? null;
        $branchIds = array_key_exists('branch_ids', $data) ? $this->resolveBranchIds($data) : null;
        unset($data['roles'], $data['branch_ids']);

        $user->update($data);

        if ($roles !== null && $request->user()->can('users.manage')) {
            $user->syncRoles($roles);
        }

        if ($branchIds !== null) {
            $user->syncAssignedBranches(
                $branchIds,
                isset($data['branch_id']) ? (int) $data['branch_id'] : ($user->branch_id !== null ? (int) $user->branch_id : null),
            );
        } elseif (array_key_exists('branch_id', $data) && $data['branch_id'] !== null) {
            $user->syncAssignedBranches(
                array_values(array_unique([...$user->accessibleBranchIds(), (int) $data['branch_id']])),
                (int) $data['branch_id'],
            );
        }

        return UserResource::make($user->load(['branch', 'branches', 'roles']));
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }

    public function syncRoles(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $user->syncRoles($data['roles']);

        return UserResource::make($user->load(['branch', 'branches', 'roles']));
    }

    public function updateStatus(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ($data['is_active'] === false && $user->hasAnyRole(['manager', 'super_admin'])) {
            return response()->json([
                'message' => 'The manager account cannot be deactivated.',
            ], 422);
        }

        $user->update(['is_active' => $data['is_active']]);

        return UserResource::make($user->load(['branch', 'branches', 'roles']));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function resolveBranchIds(array $data): array
    {
        $ids = array_map('intval', $data['branch_ids'] ?? []);

        if (isset($data['branch_id']) && $data['branch_id'] !== null) {
            $ids[] = (int) $data['branch_id'];
        }

        return array_values(array_unique($ids));
    }
}
