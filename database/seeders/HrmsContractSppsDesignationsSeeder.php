<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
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

        $contractTypeId = HrmsEmployeeType::query()->where('code', 'contract')->value('id');
        $shortTermTypeId = HrmsEmployeeType::query()->where('code', 'short_term_expert')->value('id');

        if (! $contractTypeId) {
            $this->command?->warn('Contract employee type missing.');

            return;
        }

        $contractTypeId = (int) $contractTypeId;
        $shortTermTypeId = $shortTermTypeId ? (int) $shortTermTypeId : null;

        $designationIds = [];

        DB::transaction(function () use ($rows, $contractTypeId, $shortTermTypeId, &$designationIds): void {
            foreach (['SPPS-I' => 1, 'SPPS-II' => 2, 'SPPS-III' => 3] as $code => $grade) {
                HrmsPayScale::query()->updateOrCreate(
                    ['code' => $code],
                    [
                        'label' => $code,
                        'numericGrade' => $grade,
                        'scaleType' => 'SPPS',
                    ],
                );
            }

            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $payScaleLabel = strtoupper(trim((string) $row['payScale']));

                $designation = HrmsDesignation::query()
                    ->whereNull('projectId')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orderBy('id')
                    ->first();

                $payload = [
                    'name' => $name,
                    'projectId' => null,
                    'payScaleLabel' => $payScaleLabel,
                    'allowsTimeScale' => false,
                    'level' => $payScaleLabel,
                    'status' => 'active',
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
