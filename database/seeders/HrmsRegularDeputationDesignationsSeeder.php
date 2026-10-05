<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgType;
use App\Models\HrmsPayScale;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds the Regular / Deputation designation catalog (25 sanctioned post titles).
 *
 * Client rule: Regular and Deputation share the same titles, but each employment
 * type gets its own hrms_designations rows (employeeTypeId + pivot link).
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

        /** @var list<array{sortOrder: int, name: string, bps: int, orgType?: string}> $rows */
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

        $orgTypeIdsByName = Schema::hasTable('hrms_org_types')
            ? HrmsOrgType::query()->pluck('id', 'name')->map(fn ($id): int => (int) $id)->all()
            : [];

        /** @var array<string, list<int>> $designationIdsByType */
        $designationIdsByType = [
            'regular' => [],
            'deputation' => [],
        ];

        DB::transaction(function () use ($rows, $typeIds, $orgTypeIdsByName, &$designationIdsByType): void {
            $typeIdList = array_values($typeIds);

            foreach ($rows as $row) {
                $name = trim((string) $row['name']);
                if ($name === '') {
                    continue;
                }

                $payScaleGrade = 'BPS-'.(int) $row['bps'];
                $nameKey = mb_strtolower($name);
                $orgTypeName = trim((string) ($row['orgType'] ?? ''));
                $orgTypeId = ($orgTypeName !== '' && isset($orgTypeIdsByName[$orgTypeName]))
                    ? $orgTypeIdsByName[$orgTypeName]
                    : null;

                foreach (self::TYPE_CODES as $typeCode) {
                    $typeId = (int) $typeIds[$typeCode];
                    $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($typeId, $payScaleGrade);

                    $designation = $this->resolveRowForType($nameKey, $typeId, $typeCode);

                    $payload = [
                        'name' => $name,
                        'payScaleId' => $payScaleId,
                        'status' => 'active',
                        'employeeTypeId' => $typeId,
                    ];

                    // Org type is required for Organization-module seat designations (Regular).
                    if ($orgTypeId && $typeCode === 'regular') {
                        $payload['orgTypeId'] = $orgTypeId;
                    }

                    if ($designation) {
                        $designation->fill($payload)->save();
                    } else {
                        $designation = HrmsDesignation::query()->create($payload);
                    }

                    $designationIdsByType[$typeCode][] = (int) $designation->getKey();
                }
            }

            foreach (self::TYPE_CODES as $typeCode) {
                $designationIdsByType[$typeCode] = array_values(array_unique($designationIdsByType[$typeCode]));
            }

            if (! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            // Rebuild pivot: each row belongs to exactly one of Regular / Deputation.
            DB::table('hrms_designation_employee_types')
                ->whereIn('employeeTypeId', $typeIdList)
                ->delete();

            $pivotRows = [];
            foreach (self::TYPE_CODES as $typeCode) {
                $typeId = (int) $typeIds[$typeCode];
                foreach ($designationIdsByType[$typeCode] as $designationId) {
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
            'Regular/Deputation designations: %d Regular rows + %d Deputation rows (same titles, separate records).',
            count($designationIdsByType['regular']),
            count($designationIdsByType['deputation']),
        ));
    }

    /**
     * Find an existing designation row for this employment type, or null to create.
     */
    private function resolveRowForType(string $nameKey, int $typeId, string $typeCode): ?HrmsDesignation
    {
        // Already typed for this employment type.
        $typed = HrmsDesignation::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
            ->where('employeeTypeId', $typeId)
            ->orderBy('id')
            ->first();

        if ($typed) {
            return $typed;
        }

        // Claim an untyped same-name row.
        $untyped = HrmsDesignation::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
            ->whereNull('employeeTypeId')
            ->orderBy('id')
            ->first();

        if ($untyped) {
            return $untyped;
        }

        // Legacy shared catalog row (FK Regular, pivot had both types): Regular keeps it.
        if ($typeCode === 'regular') {
            return HrmsDesignation::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$nameKey])
                ->orderBy('id')
                ->first();
        }

        // Deputation always gets its own row when Regular already owns the legacy one.
        return null;
    }
}
