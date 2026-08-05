<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            MachineSeeder::class,
            SettingSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
