<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Models\HrmsPositionProject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds Contract Project Pay Scales (Under PSDP) projects + designations.
 */
class HrmsContractPsdpDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_psdp_projects.php');
        if (! is_file($path)) {
            $this->command?->warn('Contract PSDP projects data file missing.');

            return;
        }

        /** @var list<array{project: array{code: string, name: string}, designations: list<array{sortOrder: int, name: string, payScale: string}>}> $projects */
        $projects = require $path;

        $contractTypeId = HrmsEmployeeType::query()->where('code', 'contract')->value('id');
        if (! $contractTypeId) {
            $this->command?->warn('Contract employee type missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }
        $contractTypeId = (int) $contractTypeId;

        $designationIds = [];

        DB::transaction(function () use ($projects, $contractTypeId, &$designationIds): void {
            foreach ([5, 6, 7, 8, 9] as $pps) {
                HrmsPayScale::query()->updateOrCreate(
                    ['code' => 'PPS-'.str_pad((string) $pps, 2, '0', STR_PAD_LEFT)],
                    [
                        'label' => 'PPS-'.str_pad((string) $pps, 2, '0', STR_PAD_LEFT),
                        'numericGrade' => $pps,
                        'scaleType' => 'PPS',
                    ],
                );
            }

            HrmsPayScale::query()->updateOrCreate(
                ['code' => 'LUMP-SUM'],
                [
                    'label' => 'Lump-Sum Pay',
                    'numericGrade' => null,
                    'scaleType' => 'LUMP_SUM',
                ],
            );

            foreach ($projects as $bundle) {
                $project = HrmsPositionProject::query()->updateOrCreate(
                    ['code' => $bundle['project']['code']],
                    [
                        'name' => $bundle['project']['name'],
                        'status' => 'active',
                    ],
                );

                foreach ($bundle['designations'] as $row) {
                    $name = trim((string) $row['name']);
                    if ($name === '') {
                        continue;
                    }

                    $payScaleLabel = trim((string) $row['payScale']);

                    $designation = HrmsDesignation::query()
                        ->where('projectId', (int) $project->id)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->orderBy('id')
                        ->first();

                    $payload = [
                        'name' => $name,
                        'projectId' => (int) $project->id,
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
            }

            $designationIds = array_values(array_unique($designationIds));

            if ($designationIds === [] || ! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            $projectDesignationIds = DB::table('hrms_designations')
                ->whereNotNull('projectId')
                ->pluck('id')
                ->all();

            if ($projectDesignationIds !== []) {
                DB::table('hrms_designation_employee_types')
                    ->where('employeeTypeId', $contractTypeId)
                    ->whereIn('designationId', $projectDesignationIds)
                    ->delete();
            }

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
            'Contract PSDP designations: %d posts across %d projects linked to Contract.',
            count($designationIds),
            count($projects),
        ));
    }
}
