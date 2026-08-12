<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsChargeType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsChargeTypesSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, positionRule: string, sortOrder: int}>
     */
    public const TYPES = [
        ['code' => 'additional_charge', 'name' => 'Additional Charge', 'positionRule' => 'current_and_one_up', 'sortOrder' => 1],
        ['code' => 'current_charge', 'name' => 'Current Charge', 'positionRule' => 'current', 'sortOrder' => 2],
        ['code' => 'acting_charge', 'name' => 'Acting Charge', 'positionRule' => 'current', 'sortOrder' => 3],
        ['code' => 'look_after_charge', 'name' => 'Look After Charge', 'positionRule' => 'current', 'sortOrder' => 4],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            $this->command?->warn('HrmsChargeTypesSeeder: hrms_charge_types table missing.');

            return;
        }

        foreach (self::TYPES as $type) {
            HrmsChargeType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'positionRule' => $type['positionRule'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ],
            );
        }

        $this->command?->info('HrmsChargeTypesSeeder: '.count(self::TYPES).' charge types seeded.');
    }
}
