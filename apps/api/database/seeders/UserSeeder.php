<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $ho = Branch::query()->where('code', 'HO')->firstOrFail();

        $manager = User::query()->updateOrCreate(
            ['email' => 'manager@printhouse.test'],
            [
                'name' => 'Operations Manager',
                'branch_id' => $ho->id,
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $manager->syncRoles([RoleName::Manager->value]);
        $manager->syncAssignedBranches([$ho->id], $ho->id);

        $ho->update(['manager_user_id' => $manager->id]);
    }
}
