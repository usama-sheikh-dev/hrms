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
 * Seeds SPPS designations and links them to:
 * - Contract (Special Professional Pay Scales)
 * - Short Term Expert (legacy SPPS posts)
 */
class HrmsContractSppsDesignationsSeeder extends Seeder
{
    /** @var list<string> */
    private const TYPE_CODES = ['contract', 'short_term_expert'];

    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_spps_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('Contract SPPS designations data file missing.');

            return;
        }

        /** @var list<array{sortOrder: int, name: string, payScale: string}> $rows */
        $rows = require $path;

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', self::TYPE_CODES)
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($typeIds === []) {
            $this->command?->warn('Contract / Short Term employee types missing.');

            return;
        }

        $designationIds = [];

        DB::transaction(function () use ($rows, $typeIds, &$designationIds): void {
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

            $typeIdList = array_values($typeIds);

            // Refresh SPPS designation links for Contract + Short Term only.
            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', $typeIdList)
                ->whereIn('designationId', $designationIds)
                ->delete();

            // For short_term: replace all existing designation links with SPPS list.
            if (isset($typeIds['short_term_expert'])) {
                DB::table('hrms_designation_employee_types')
                    ->where('employeeTypeId', $typeIds['short_term_expert'])
                    ->delete();
            }

            // For contract: only refresh these SPPS rows (keep PSDP project links).
            if (isset($typeIds['contract'])) {
                DB::table('hrms_designation_employee_types')
                    ->where('employeeTypeId', $typeIds['contract'])
                    ->whereIn('designationId', $designationIds)
                    ->delete();
            }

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
            'SPPS designations: %d posts linked to Contract + Short Term.',
            count($designationIds),
        ));
    }
}
