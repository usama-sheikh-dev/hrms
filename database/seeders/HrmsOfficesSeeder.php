<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsOffice;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures the office-type catalog has Head / Regional / Sub / Admin Pool.
 * Used by All Office Types filters, organogram forms, and employee posting.
 */
class HrmsOfficesSeeder extends Seeder
{
    /**
     * @var list<array{code: string, type: string, name: string, sortOrder: int}>
     */
    public const TYPES = [
        [
            'code' => HrmsOffice::CODE_HEAD,
            'type' => HrmsOfficeScope::HEAD_OFFICE,
            'name' => 'Head Office',
            'sortOrder' => 1,
        ],
        [
            'code' => HrmsOffice::CODE_REGIONAL,
            'type' => HrmsOfficeScope::REGIONAL_OFFICE,
            'name' => 'Regional Office',
            'sortOrder' => 2,
        ],
        [
            'code' => HrmsOffice::CODE_SUB,
            'type' => HrmsOfficeScope::SUB_OFFICE,
            'name' => 'Sub Office',
            'sortOrder' => 3,
        ],
        [
            'code' => HrmsOffice::CODE_ADMIN_POOL,
            'type' => HrmsOfficeScope::ADMIN_POOL,
            'name' => 'Admin Pool',
            'sortOrder' => 4,
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            $this->command?->warn('HrmsOfficesSeeder: hrms_offices table missing.');

            return;
        }

        foreach (self::TYPES as $type) {
            $payload = [
                'name' => $type['name'],
                'type' => $type['type'],
                'sortOrder' => $type['sortOrder'],
                'isActive' => true,
                'status' => 'active',
                'isFixed' => true,
            ];

            HrmsOffice::query()->updateOrCreate(
                ['code' => $type['code']],
                $payload,
            );
        }

        $this->command?->info('HrmsOfficesSeeder: '.count(self::TYPES).' office types seeded.');
    }
}
