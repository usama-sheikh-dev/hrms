<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsChargeType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsChargeTypesSeeder extends Seeder
{
    /**
     * @var list<array{name: string, positionRule: string, autoFilledDate: string, days: int, sortOrder: int}>
     */
    public const TYPES = [
        [
            'name' => 'Additional Charge',
            'positionRule' => HrmsChargeType::POSITION_CURRENT,
            'autoFilledDate' => 'yes',
            'days' => 89,
            'sortOrder' => 1,
        ],
        [
            'name' => 'Current Charge',
            'positionRule' => HrmsChargeType::POSITION_ONE_UP,
            'autoFilledDate' => 'yes',
            'days' => 89,
            'sortOrder' => 2,
        ],
        [
            'name' => 'Acting Charge',
            'positionRule' => HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            'autoFilledDate' => 'no',
            'days' => 0,
            'sortOrder' => 3,
        ],
        [
            'name' => 'Look After Charge',
            'positionRule' => HrmsChargeType::POSITION_CURRENT_AND_ONE_UP,
            'autoFilledDate' => 'no',
            'days' => 0,
            'sortOrder' => 4,
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            $this->command?->warn('HrmsChargeTypesSeeder: hrms_charge_types table missing.');

            return;
        }

        foreach (self::TYPES as $type) {
            HrmsChargeType::query()->updateOrCreate(
                ['name' => $type['name']],
                [
                    'positionRule' => $type['positionRule'],
                    'autoFilledDate' => $type['autoFilledDate'],
                    'days' => $type['days'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ],
            );
        }

        $this->command?->info('HrmsChargeTypesSeeder: '.count(self::TYPES).' charge types seeded.');
    }
}
