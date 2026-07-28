<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsDesignationCatalogCleanup;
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
        $sanctionedNames = [];

        DB::transaction(function () use ($rows, $typeIds, &$designationIds, &$sanctionedNames): void {
            $typeIdList = array_values($typeIds);
            $regularTypeId = (int) ($typeIds['regular'] ?? array_values($typeIds)[0]);

            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $sanctionedNames[] = mb_strtolower($name);
                $payScaleGrade = 'BPS-'.(int) $row['bps'];

                // Prefer the earliest row as the canonical catalog entry for this post name.
                $matches = HrmsDesignation::query()
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                    ->orderBy('id')
                    ->get();

                $designation = $matches->first();

                $payload = [
                    'name' => $name,
                    'payScaleGrade' => $payScaleGrade,
                    'allowsTimeScale' => (bool) ($row['allowsTimeScale'] ?? true),
                    'status' => 'active',
                    'employeeTypeId' => $regularTypeId,
                ];

                if ($designation) {
                    $designation->fill($payload)->save();
                } else {
                    $designation = HrmsDesignation::query()->create($payload);
                }

                $canonicalId = (int) $designation->getKey();
                $designationIds[] = $canonicalId;

                // Extra rows with the same name must not also claim Regular/Deputation.
                foreach ($matches as $duplicate) {
                    if ((int) $duplicate->getKey() === $canonicalId) {
                        continue;
                    }

                    if (in_array((int) $duplicate->employeeTypeId, $typeIdList, true)) {
                        $duplicate->employeeTypeId = null;
                        $duplicate->save();
                    }
                }
            }

            $designationIds = array_values(array_unique($designationIds));
            $sanctionedNames = array_values(array_unique($sanctionedNames));

            // Any other designations tagged as Regular/Deputation that are not in the
            // sanctioned 25-post list should not appear in those Create dropdowns.
            HrmsDesignation::query()
                ->whereIn('employeeTypeId', $typeIdList)
                ->whereNotIn('id', $designationIds)
                ->update(['employeeTypeId' => null]);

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

            // Remove leftover same-name catalog clones (untyped "—" rows in the list).
            $removed = HrmsDesignationCatalogCleanup::mergeSameNameDuplicates();
            if ($removed > 0) {
                $this->command?->info("Merged {$removed} duplicate designation row(s).");
            }
        });

        $this->command?->info(sprintf(
            'Regular/Deputation designations: %d posts linked to Regular + Deputation.',
            count($designationIds),
        ));
    }
}
