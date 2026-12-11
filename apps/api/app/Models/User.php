<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'password',
        'phone',
        'avatar_path',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->withTimestamps();
    }

    /**
     * Per-instance memo. BranchScope calls accessibleBranchIds() on every scoped
     * query (including each eager-loaded relation), so without this a single
     * list request fires the same branch_user lookup many times.
     *
     * @var array{key: ?int, ids: array<int, int>}|null
     */
    private ?array $accessibleBranchIdsCache = null;

    /** @return array<int, int> */
    public function accessibleBranchIds(): array
    {
        $key = $this->branch_id !== null ? (int) $this->branch_id : null;

        if (! $this->relationLoaded('branches')
            && $this->accessibleBranchIdsCache !== null
            && $this->accessibleBranchIdsCache['key'] === $key) {
            return $this->accessibleBranchIdsCache['ids'];
        }

        if ($this->relationLoaded('branches')) {
            $ids = $this->branches->pluck('id')->all();
        } else {
            $ids = $this->branches()->pluck('branches.id')->all();
        }

        if ($key !== null) {
            $ids[] = $key;
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        $this->accessibleBranchIdsCache = ['key' => $key, 'ids' => $ids];

        return $ids;
    }

    public function flushAccessibleBranchIds(): void
    {
        $this->accessibleBranchIdsCache = null;
    }

    public function canAccessBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return true;
        }

        if ($this->can('branches.view_all')) {
            return true;
        }

        return in_array((int) $branchId, $this->accessibleBranchIds(), true);
    }

    /**
     * Sync assigned locations. Primary home branch stays in users.branch_id.
     *
     * @param  array<int, int|string>  $branchIds
     */
    public function syncAssignedBranches(array $branchIds, ?int $primaryBranchId = null): void
    {
        $ids = array_values(array_unique(array_map('intval', $branchIds)));

        if ($primaryBranchId !== null && ! in_array($primaryBranchId, $ids, true)) {
            $ids[] = $primaryBranchId;
        }

        if ($ids === [] && $this->branch_id !== null) {
            $ids = [(int) $this->branch_id];
        }

        $this->branches()->sync($ids);
        $this->flushAccessibleBranchIds();
        $this->unsetRelation('branches');

        $primary = $primaryBranchId ?? $this->branch_id;
        if ($primary !== null && in_array((int) $primary, $ids, true)) {
            if ((int) $this->branch_id !== (int) $primary) {
                $this->forceFill(['branch_id' => $primary])->save();
            }
        } elseif ($ids !== []) {
            $this->forceFill(['branch_id' => $ids[0]])->save();
        }
    }

    public function hasRoleName(RoleName|string $role): bool
    {
        $roleName = $role instanceof RoleName ? $role->value : $role;

        return $this->hasRole($roleName);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRoleName(RoleName::SuperAdmin);
    }

    public function isManager(): bool
    {
        return $this->hasRoleName(RoleName::Manager);
    }

    public function isDesigner(): bool
    {
        return $this->hasRoleName(RoleName::Designer);
    }
}
