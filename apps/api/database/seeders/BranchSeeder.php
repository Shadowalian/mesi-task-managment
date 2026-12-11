<?php

namespace Database\Seeders;

use App\Enums\BranchType;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::query()->updateOrCreate(
            ['code' => 'HO'],
            [
                'name' => 'Head Office',
                'type' => BranchType::Office,
                'phone' => '+1-555-0100',
                'address' => '100 Print Avenue',
                'city' => 'Metro City',
                'timezone' => 'America/New_York',
                'is_active' => true,
                'is_central' => true,
            ],
        );

        foreach ([
            ['code' => 'BR-01', 'name' => 'Downtown Branch', 'city' => 'Metro City'],
            ['code' => 'BR-02', 'name' => 'Westside Branch', 'city' => 'Westville'],
            ['code' => 'BR-03', 'name' => 'Eastside Branch', 'city' => 'Eastport'],
        ] as $branch) {
            Branch::query()->updateOrCreate(
                ['code' => $branch['code']],
                [
                    'name' => $branch['name'],
                    'type' => BranchType::Office,
                    'phone' => '+1-555-01'.substr($branch['code'], -1),
                    'address' => "{$branch['city']} Main Street",
                    'city' => $branch['city'],
                    'timezone' => 'America/New_York',
                    'is_active' => true,
                ],
            );
        }

        Branch::query()->updateOrCreate(
            ['code' => 'WS'],
            [
                'name' => 'Central Workshop',
                'type' => BranchType::Workshop,
                'phone' => '+1-555-0199',
                'address' => '50 Machine Road',
                'city' => 'Metro City',
                'timezone' => 'America/New_York',
                'is_active' => true,
            ],
        );

        Branch::query()->updateOrCreate(
            ['code' => 'WS-02'],
            [
                'name' => 'East Workshop',
                'type' => BranchType::Workshop,
                'phone' => '+1-555-0198',
                'address' => '88 Press Lane',
                'city' => 'Eastport',
                'timezone' => 'America/New_York',
                'is_active' => true,
            ],
        );
    }
}
