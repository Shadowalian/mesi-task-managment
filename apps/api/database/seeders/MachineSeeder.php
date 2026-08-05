<?php

namespace Database\Seeders;

use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\ProductionStage;
use App\Models\Branch;
use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $workshop = Branch::query()->where('code', 'WS')->firstOrFail();

        $machines = [
            ['code' => 'WS-PR-01', 'name' => 'Digital Press HP Indigo', 'type' => MachineType::Printer, 'stage' => ProductionStage::Printing, 'capacity_per_hour' => 5000],
            ['code' => 'WS-PR-02', 'name' => 'Large Format Printer', 'type' => MachineType::Printer, 'stage' => ProductionStage::Printing, 'capacity_per_hour' => 120],
            ['code' => 'WS-CT-01', 'name' => 'Guillotine Cutter', 'type' => MachineType::Cutter, 'stage' => ProductionStage::Cutting, 'capacity_per_hour' => 800],
            ['code' => 'WS-LM-01', 'name' => 'Hot Laminator', 'type' => MachineType::Laminator, 'stage' => ProductionStage::Laminating, 'capacity_per_hour' => 200],
            ['code' => 'WS-BD-01', 'name' => 'Perfect Binder', 'type' => MachineType::Binder, 'stage' => ProductionStage::Binding, 'capacity_per_hour' => 150],
            ['code' => 'WS-FN-01', 'name' => 'Finishing Station', 'type' => MachineType::Finisher, 'stage' => ProductionStage::Finishing, 'capacity_per_hour' => 300],
            ['code' => 'WS-PK-01', 'name' => 'Packaging Line', 'type' => MachineType::Packager, 'stage' => ProductionStage::Packaging, 'capacity_per_hour' => 400],
        ];

        foreach ($machines as $machine) {
            Machine::query()->updateOrCreate(
                ['code' => $machine['code']],
                array_merge($machine, [
                    'branch_id' => $workshop->id,
                    'status' => MachineStatus::Idle,
                ]),
            );
        }
    }
}
