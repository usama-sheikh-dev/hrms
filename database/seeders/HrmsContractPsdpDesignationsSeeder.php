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
 * Seeds PSDP projects + designations:
 * - SDP → Contract (Project Pay Scales Under PSDP)
 * - PMYSDP → Short Term
 */
class HrmsContractPsdpDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_contract_psdp_projects.php');
        if (! is_file($path)) {
            $this->command?->warn('PSDP projects data file missing.');

            return;
        }

        /** @var list<array{employeeTypeCode: string, project: array{code: string, name: string}, designations: list<array{sortOrder: int, name: string, payScale: string}>}> $projects */
        $projects = require $path;

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', ['contract', 'short_term_expert'])
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($typeIds === []) {
            $this->command?->warn('Contract / Short Term employee types missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        /** @var array<string, list<int>> $designationIdsByType */
        $designationIdsByType = [
            'contract' => [],
            'short_term_expert' => [],
        ];

        DB::transaction(function () use ($projects, $typeIds, &$designationIdsByType): void {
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
                $typeCode = (string) ($bundle['employeeTypeCode'] ?? '');
                if (! isset($typeIds[$typeCode])) {
                    $this->command?->warn("Employee type [{$typeCode}] missing for project {$bundle['project']['code']}.");

                    continue;
                }

                $project = HrmsPositionProject::query()->updateOrCreate(
                    ['code' => $bundle['project']['code']],
                    [
                        'name' => $bundle['project']['name'],
                        'category' => $typeCode === 'short_term_expert'
                            ? HrmsPositionProject::CATEGORY_SHORT_TERM
                            : HrmsPositionProject::CATEGORY_PSDP,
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

                    $designationIdsByType[$typeCode][] = (int) $designation->getKey();
                }

                // Hide legacy joined labels so each active post is one dropdown option.
                $activeNames = collect($bundle['designations'])
                    ->map(fn (array $row): string => mb_strtolower(trim((string) $row['name'])))
                    ->filter()
                    ->values()
                    ->all();
                $activeNameSet = array_fill_keys($activeNames, true);

                HrmsDesignation::query()
                    ->where('projectId', (int) $project->id)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->each(function (HrmsDesignation $designation) use ($activeNameSet): void {
                        $key = mb_strtolower(trim((string) $designation->name));
                        if ($key === '' || isset($activeNameSet[$key])) {
                            return;
                        }

                        $designation->status = 'inactive';
                        $designation->save();
                    });
            }

            if (! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            $allProjectDesignationIds = DB::table('hrms_designations')
                ->whereNotNull('projectId')
                ->pluck('id')
                ->all();

            // Refresh PSDP (project-linked) pivots for Contract + Short Term only.
            if ($allProjectDesignationIds !== []) {
                DB::table('hrms_designation_employee_types')
                    ->whereIn('employeeTypeId', array_values($typeIds))
                    ->whereIn('designationId', $allProjectDesignationIds)
                    ->delete();
            }

            $pivotRows = [];
            foreach ($designationIdsByType as $typeCode => $designationIds) {
                $typeId = $typeIds[$typeCode] ?? null;
                if (! $typeId) {
                    continue;
                }

                foreach (array_values(array_unique($designationIds)) as $designationId) {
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
            'PSDP designations: %d Contract (SDP), %d Short Term (PMYSDP).',
            count(array_unique($designationIdsByType['contract'] ?? [])),
            count(array_unique($designationIdsByType['short_term_expert'] ?? [])),
        ));
    }
}
