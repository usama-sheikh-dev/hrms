<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds SPPS designations and links them to Contract only
 * (Special Professional Pay Scales). Short Term uses PMYSDP posts.
 */
class HrmsContractSppsDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_spps_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('Contract SPPS designations data file missing.');

            return;
        }

        /** @var list<array{sortOrder: int, name: string, payScale: string}> $rows */
        $rows = require $path;

        $contractTypeId = HrmsEmployeeType::query()->where('code', 'contract_spps')->value('id');
        $shortTermTypeId = HrmsEmployeeType::query()->where('code', 'short_term_expert')->value('id');

        if (! $contractTypeId) {
            $this->command?->warn('Contract (SPPS) employee type missing.');

            return;
        }

        $contractTypeId = (int) $contractTypeId;
        $shortTermTypeId = $shortTermTypeId ? (int) $shortTermTypeId : null;

        $designationIds = [];

        DB::transaction(function () use ($rows, $contractTypeId, $shortTermTypeId, &$designationIds): void {
            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $payScaleGrade = HrmsPayScaleGrades::normalize(strtoupper(trim((string) $row['payScale'])));
                $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($contractTypeId, $payScaleGrade);

                $designation = HrmsDesignation::query()
                    ->whereNull('projectId')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orderBy('id')
                    ->first();

                $payload = [
                    'name' => $name,
                    'projectId' => null,
                    'payScaleId' => $payScaleId,
                    'payScaleGrade' => $payScaleGrade,
                    'allowsTimeScale' => false,
                    'status' => 'active',
                    'employeeTypeId' => (int) $contractTypeId,
                ];

                if ($designation) {
                    $designation->fill($payload)->save();
                } else {
                    $designation = HrmsDesignation::query()->create($payload);
                }

                $designationIds[] = (int) $designation->getKey();
            }

            $designationIds = array_values(array_unique($designationIds));

            if ($designationIds === [] || ! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            // SPPS posts belong to Contract only — remove any Short Term links.
            $typeIdsToRefresh = [$contractTypeId];
            if ($shortTermTypeId) {
                $typeIdsToRefresh[] = $shortTermTypeId;
            }

            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', $typeIdsToRefresh)
                ->whereIn('designationId', $designationIds)
                ->delete();

            $pivotRows = array_map(
                fn (int $designationId): array => [
                    'designationId' => $designationId,
                    'employeeTypeId' => $contractTypeId,
                ],
                $designationIds,
            );

            foreach (array_chunk($pivotRows, 100) as $chunk) {
                DB::table('hrms_designation_employee_types')->insertOrIgnore($chunk);
            }
        });

        $this->command?->info(sprintf(
            'SPPS designations: %d posts linked to Contract only.',
            count($designationIds),
        ));
    }
}
