<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsOffice;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Office-type catalog: Head / Regional / Sub / Admin Pool (4 concrete rows).
 * Organogram UI merges Regional + Sub in code; relations use hrms_offices.id.
 */
class HrmsOfficesSeeder extends Seeder
{
    /**
     * @var list<array{type: string, name: string, sortOrder: int}>
     */
    public const TYPES = [
        [
            'type' => HrmsOfficeScope::HEAD_OFFICE,
            'name' => 'Head Office',
            'sortOrder' => 1,
        ],
        [
            'type' => HrmsOfficeScope::REGIONAL_OFFICE,
            'name' => 'Regional Office',
            'sortOrder' => 2,
        ],
        [
            'type' => HrmsOfficeScope::SUB_OFFICE,
            'name' => 'Sub Office',
            'sortOrder' => 3,
        ],
        [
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
            HrmsOffice::query()->updateOrCreate(
                ['type' => $type['type']],
                [
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'isActive' => true,
                    'status' => 'active',
                    'isFixed' => true,
                ],
            );
        }

        $this->removeExtraOfficeTypes();

        $this->command?->info('HrmsOfficesSeeder: '.count(self::TYPES).' office types seeded.');
    }

    private function removeExtraOfficeTypes(): void
    {
        $keepTypes = array_column(self::TYPES, 'type');
        $keepIds = HrmsOffice::query()->whereIn('type', $keepTypes)->pluck('id')->all();
        $extraIds = HrmsOffice::query()->whereNotIn('type', $keepTypes)->pluck('id')->all();

        if ($extraIds === []) {
            return;
        }

        $replacementId = HrmsOffice::query()
            ->where('type', HrmsOfficeScope::REGIONAL_OFFICE)
            ->value('id')
            ?? HrmsOffice::query()->where('type', HrmsOfficeScope::HEAD_OFFICE)->value('id');

        if ($replacementId !== null) {
            if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'centreId')) {
                DB::table('hrms_posts')
                    ->whereIn('centreId', $extraIds)
                    ->update(['centreId' => $replacementId]);
            }

            if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', 'centreId')) {
                DB::table('hrms_employee_postings')
                    ->whereIn('centreId', $extraIds)
                    ->update(['centreId' => $replacementId]);
            }

            foreach ([
                'hrms_org_units',
                'hrms_org_wings',
                'hrms_org_directors',
                'hrms_org_deputy_directors',
                'hrms_org_assistant_directors',
            ] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'officeId')) {
                    DB::table($table)
                        ->whereIn('officeId', $extraIds)
                        ->update(['officeId' => $replacementId]);
                }
            }
        }

        if (Schema::hasColumn('hrms_offices', 'parentId')) {
            DB::table('hrms_offices')
                ->whereIn('parentId', $extraIds)
                ->update(['parentId' => null]);
        }

        HrmsOffice::query()->whereIn('id', $extraIds)->delete();

        $this->command?->info(
            'HrmsOfficesSeeder: removed '.count($extraIds).' extra office type(s); kept '.count($keepIds).'.'
        );
    }
}
