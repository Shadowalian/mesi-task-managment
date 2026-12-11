<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /** @var array<int, string> */
    private array $permissions = [
        'branches.view_all',
        'branches.view',
        'branches.manage',
        'users.view',
        'users.manage',
        'customers.view',
        'customers.manage',
        'orders.view',
        'orders.manage',
        'orders.transition',
        'quotations.view',
        'quotations.manage',
        'design_requests.view',
        'design_requests.manage',
        'design_versions.manage',
        'design_versions.review',
        'production.view',
        'production.manage',
        'deliveries.view',
        'deliveries.manage',
        'invoices.view',
        'invoices.manage',
        'payments.view',
        'payments.manage',
        'reports.view',
        'reports.export',
        'settings.view',
        'settings.manage',
        'products.view',
        'products.manage',
        'machines.view',
        'machines.manage',
        'activity_logs.view',
        'attachments.manage',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $all = Permission::all();

        Role::firstOrCreate(['name' => RoleName::SuperAdmin->value, 'guard_name' => 'web'])
            ->syncPermissions($all);

        Role::firstOrCreate(['name' => RoleName::Manager->value, 'guard_name' => 'web'])
            ->syncPermissions($all);

        Role::firstOrCreate(['name' => RoleName::BranchReceptionist->value, 'guard_name' => 'web'])
            ->syncPermissions([
                'users.view',
                'customers.view',
                'customers.manage',
                'orders.view',
                'orders.manage',
                'orders.transition',
                'design_requests.view',
                'design_requests.manage',
                'design_versions.review',
                'production.view',
                'production.manage',
                'deliveries.view',
                'deliveries.manage',
                'products.view',
                'attachments.manage',
                'settings.view',
            ]);

        Role::firstOrCreate(['name' => RoleName::Designer->value, 'guard_name' => 'web'])
            ->syncPermissions([
                'orders.view',
                'design_requests.view',
                'design_requests.manage',
                'design_versions.manage',
                'attachments.manage',
                'settings.view',
            ]);

        Role::firstOrCreate(['name' => RoleName::WorkshopReceptionist->value, 'guard_name' => 'web'])
            ->syncPermissions([
                'orders.view',
                'orders.transition',
                'production.view',
                'production.manage',
                'deliveries.view',
                'deliveries.manage',
                'machines.view',
                'attachments.manage',
                'settings.view',
            ]);
    }
}
