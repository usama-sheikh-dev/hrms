<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds Short Term designations (SPPS-style grades).
 * Data: database/seeders/data/hrms_short_term_designations.php
 */
class HrmsShortTermDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_short_term_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('Short Term designations data file missing.');

            return;
        }

        /** @var list<array{sortOrder: int, name: string, payScale: string}> $rows */
        $rows = require $path;

        $shortTermTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)
            ->value('id');

        if (! $shortTermTypeId) {
            $this->command?->warn('Short Term employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $shortTermTypeId = (int) $shortTermTypeId;
        $designationIds = [];
        $activeNames = [];

        DB::transaction(function () use ($rows, $shortTermTypeId, &$designationIds, &$activeNames): void {
            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $activeNames[mb_strtolower($name)] = true;
                $payScaleGrade = HrmsPayScaleGrades::normalize(strtoupper(trim((string) $row['payScale'])));
                $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($shortTermTypeId, $payScaleGrade);

                $designation = HrmsDesignation::query()
                    ->whereNull('projectId')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                    ->orderBy('id')
                    ->first();

                $payload = [
                    'name' => $name,
                    'projectId' => null,
                    'payScaleId' => $payScaleId,
                    'payScaleGrade' => $payScaleGrade,
                    'allowsTimeScale' => false,
                    'status' => 'active',
                    'employeeTypeId' => $shortTermTypeId,
                ];

                if ($designation) {
                    $designation->fill($payload)->save();
                } else {
                    $designation = HrmsDesignation::query()->create($payload);
                }

                $designationIds[] = (int) $designation->getKey();
            }

            // Deactivate Short Term (null project) titles no longer in the seed list.
            HrmsDesignation::query()
                ->whereNull('projectId')
                ->where('employeeTypeId', $shortTermTypeId)
                ->where('status', 'active')
                ->orderBy('id')
                ->each(function (HrmsDesignation $designation) use ($activeNames): void {
                    $key = mb_strtolower(trim((string) $designation->name));
                    if ($key === '' || isset($activeNames[$key])) {
                        return;
                    }

                    $designation->status = 'inactive';
                    $designation->save();
                });

            $designationIds = array_values(array_unique($designationIds));

            if ($designationIds === [] || ! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            // Replace all Short Term pivots so project-scoped leftovers (e.g. PMYSDP) drop off.
            DB::table('hrms_designation_employee_types')
                ->where('employeeTypeId', $shortTermTypeId)
                ->delete();

            $pivotRows = array_map(
                fn (int $designationId): array => [
                    'designationId' => $designationId,
                    'employeeTypeId' => $shortTermTypeId,
                ],
                $designationIds,
            );

            foreach (array_chunk($pivotRows, 100) as $chunk) {
                DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
            }
        });

        $this->command?->info(sprintf(
            'Short Term designations: %d posts linked.',
            count($designationIds),
        ));
    }
}
