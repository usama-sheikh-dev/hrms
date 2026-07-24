<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds the Regular / Deputation designation catalog (25 sanctioned posts)
 * and links them only to those two employment types for Create + Posting dropdowns.
 */
class HrmsRegularDeputationDesignationsSeeder extends Seeder
{
    /** @var list<string> */
    private const TYPE_CODES = ['regular', 'deputation'];

    public function run(): void
    {
        $path = database_path('seeders/data/hrms_regular_deputation_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('Regular/Deputation designations data file missing.');

            return;
        }

        /** @var list<array{sortOrder: int, name: string, bps: int, allowsTimeScale: bool}> $rows */
        $rows = require $path;

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', self::TYPE_CODES)
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($typeIds) < 2) {
            $this->command?->warn('Regular/Deputation employee types missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $designationIds = [];

        DB::transaction(function () use ($rows, $typeIds, &$designationIds): void {
            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $payScaleGrade = 'BPS-'.(int) $row['bps'];
                $level = 'BPS '.(int) $row['bps'];

                $designation = HrmsDesignation::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orderBy('id')
                    ->first();

                $payload = [
                    'name' => $name,
                    'payScaleGrade' => $payScaleGrade,
                    'allowsTimeScale' => (bool) ($row['allowsTimeScale'] ?? true),
                    'level' => $level,
                    'status' => 'active',
                    'employeeTypeId' => isset($typeIds['regular'])
                        ? (int) $typeIds['regular']
                        : ((int) (array_values($typeIds)[0] ?? 0) ?: null),
                ];

                if ($designation) {
                    $designation->fill($payload)->save();
                } else {
                    $designation = HrmsDesignation::query()->create($payload);
                }

                $designationIds[] = (int) $designation->getKey();
            }

            $designationIds = array_values(array_unique($designationIds));
            $typeIdList = array_values($typeIds);

            if (
                $designationIds === []
                || ! Schema::hasTable('hrms_designation_employee_types')
            ) {
                return;
            }

            // Regular + Deputation dropdowns should show only this sanctioned list.
            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', $typeIdList)
                ->delete();

            $pivotRows = [];
            foreach ($designationIds as $designationId) {
                foreach ($typeIdList as $typeId) {
                    $pivotRows[] = [
                        'designationId' => $designationId,
                        'employeeTypeId' => $typeId,
                    ];
                }
            }

            foreach (array_chunk($pivotRows, 100) as $chunk) {
                DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
            }
        });

        $this->command?->info(sprintf(
            'Regular/Deputation designations: %d posts linked to Regular + Deputation.',
            count($designationIds),
        ));
    }
}
