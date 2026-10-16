<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsPenalty;
use App\Models\HrmsPenaltyType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsPenaltyCatalogSeeder extends Seeder
{
    /**
     * @var list<array{name: string, sortOrder: int, penalties: list<string>}>
     */
    public const CATALOG = [
        [
            'name' => 'Major',
            'sortOrder' => 1,
            'penalties' => [
                'Reduction to a lower post',
                'Compulsory retirement',
                'Removal from Service',
                'Dismissal from service',
            ],
        ],
        [
            'name' => 'Minor',
            'sortOrder' => 2,
            'penalties' => [
                'Censure',
                'Withholding of promotion',
                'Withholding of increment',
                'Recovery from pay',
            ],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_penalty_types') || ! Schema::hasTable('hrms_penalties')) {
            $this->command?->warn('HrmsPenaltyCatalogSeeder: penalty catalog tables missing.');

            return;
        }

        foreach (self::CATALOG as $typeDef) {
            $type = HrmsPenaltyType::query()->updateOrCreate(
                ['name' => $typeDef['name']],
                [
                    'sortOrder' => $typeDef['sortOrder'],
                    'status' => 'active',
                ],
            );

            foreach (array_values($typeDef['penalties']) as $index => $penaltyName) {
                HrmsPenalty::query()->updateOrCreate(
                    [
                        'penaltyTypeId' => (int) $type->getKey(),
                        'name' => $penaltyName,
                    ],
                    [
                        'sortOrder' => $index + 1,
                        'status' => 'active',
                    ],
                );
            }
        }

        $this->command?->info('HrmsPenaltyCatalogSeeder: penalty types and penalties seeded.');
    }
}
