<?php

namespace App\Console\Commands;

use App\Enums\BranchType;
use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EnsureCentralBranch extends Command
{
    protected $signature = 'app:ensure-central-branch';

    protected $description = 'Create or mark the Head Office central branch (non-deletable)';

    public function handle(): int
    {
        $branch = Branch::query()
            ->where('is_central', true)
            ->orWhereRaw('UPPER(code) = ?', ['HO'])
            ->orWhereRaw('LOWER(name) = ?', ['head office'])
            ->first();

        if ($branch) {
            $branch->forceFill([
                'code' => 'HO',
                'name' => $branch->name ?: 'Head Office',
                'type' => $branch->type ?? BranchType::Office,
                'is_active' => true,
                'is_central' => true,
            ])->save();

            $this->info("Central branch ready: {$branch->code} — {$branch->name} (id {$branch->id})");
        } else {
            $branch = Branch::query()->create([
                'code' => 'HO',
                'name' => 'Head Office',
                'type' => BranchType::Office,
                'phone' => null,
                'address' => null,
                'city' => null,
                'timezone' => 'UTC',
                'is_active' => true,
                'is_central' => true,
            ]);

            $this->info("Created central branch: HO — Head Office (id {$branch->id})");
        }

        // Point users with missing/deleted branch_id at the central office.
        $validIds = Branch::query()->pluck('id')->all();
        $fixed = User::query()
            ->where(function ($q) use ($validIds) {
                $q->whereNull('branch_id');
                if ($validIds !== []) {
                    $q->orWhereNotIn('branch_id', $validIds);
                }
            })
            ->update(['branch_id' => $branch->id]);

        if ($fixed > 0) {
            $this->info("Reassigned {$fixed} user(s) to central branch {$branch->id}.");
        }

        // Keep manager_user_id on central if empty.
        if ($branch->manager_user_id === null) {
            $manager = User::query()
                ->role(RoleName::Manager->value)
                ->orderBy('id')
                ->first();
            if ($manager) {
                $branch->forceFill(['manager_user_id' => $manager->id])->save();
            }
        }

        // Attach central branch to managers if they have no branch pivot rows.
        $managers = User::query()->role([RoleName::Manager->value, RoleName::SuperAdmin->value])->get();
        foreach ($managers as $manager) {
            if (! $manager->branches()->where('branches.id', $branch->id)->exists()) {
                $manager->branches()->syncWithoutDetaching([$branch->id]);
            }
            if ($manager->branch_id === null || ! in_array((int) $manager->branch_id, $validIds, true)) {
                $manager->forceFill(['branch_id' => $branch->id])->save();
            }
        }

        // Receptionists should not manage company locations.
        $receptionist = Role::findByName(RoleName::BranchReceptionist->value, 'web');
        if ($receptionist && $receptionist->hasPermissionTo('branches.view')) {
            $receptionist->revokePermissionTo('branches.view');
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
            $this->info('Revoked branches.view from branch_receptionist.');
        }

        return self::SUCCESS;
    }
}
