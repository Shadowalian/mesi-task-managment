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

    /** @return array<int, int> */
    public function accessibleBranchIds(): array
    {
        if ($this->relationLoaded('branches')) {
            $ids = $this->branches->pluck('id')->all();
        } else {
            $ids = $this->branches()->pluck('branches.id')->all();
        }

        if ($this->branch_id !== null) {
            $ids[] = (int) $this->branch_id;
        }

        return array_values(array_unique(array_map('intval', $ids)));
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
