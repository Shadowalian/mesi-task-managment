<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $globalSettings = [
            ['group' => 'general', 'key' => 'company_name', 'value' => ['text' => 'PrintHouse'], 'is_public' => true],
            ['group' => 'billing', 'key' => 'currency', 'value' => ['code' => 'USD', 'symbol' => '$'], 'is_public' => true],
            ['group' => 'billing', 'key' => 'tax_rate', 'value' => ['rate' => 0], 'is_public' => true],
            ['group' => 'billing', 'key' => 'invoice_prefix', 'value' => ['prefix' => 'INV'], 'is_public' => false],
            ['group' => 'orders', 'key' => 'default_priority', 'value' => ['priority' => 'normal'], 'is_public' => false],
            ['group' => 'orders', 'key' => 'quotation_valid_days', 'value' => ['days' => 14], 'is_public' => false],
            ['group' => 'orders', 'key' => 'due_yellow_days', 'value' => ['days' => 3], 'is_public' => true],
            ['group' => 'orders', 'key' => 'due_red_days', 'value' => ['days' => 1], 'is_public' => true],
        ];

        foreach ($globalSettings as $setting) {
            Setting::query()->updateOrCreate(
                ['branch_id' => null, 'key' => $setting['key']],
                [
                    'group' => $setting['group'],
                    'value' => $setting['value'],
                    'is_public' => $setting['is_public'],
                ],
            );
        }

        $ho = Branch::query()->where('code', 'HO')->first();

        if ($ho !== null) {
            Setting::query()->updateOrCreate(
                ['branch_id' => $ho->id, 'key' => 'workshop_hours'],
                [
                    'group' => 'production',
                    'value' => ['open' => '08:00', 'close' => '18:00', 'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat']],
                    'is_public' => false,
                ],
            );
        }
    }
}
