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
 * Seeds employment-type pay-scale catalogs (name only) and backfills designation.payScaleId.
 */
class HrmsPayScalesSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            $this->command?->warn('hrms_pay_scales table missing; run migrations first.');

            return;
        }

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', HrmsEmployeeTypeCatalog::CANONICAL_CODES)
            ->pluck('id', 'code')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($typeIds === []) {
            $this->command?->warn('Employee types missing; run HrmsEmployeeTypesSeeder first.');

            return;
        }

        DB::transaction(function () use ($typeIds): void {
            foreach ($this->catalogByTypeCode() as $typeCode => $names) {
                $typeId = (int) ($typeIds[$typeCode] ?? 0);
                if ($typeId <= 0) {
                    $this->command?->warn("Employee type [{$typeCode}] missing; skipped pay scales.");

                    continue;
                }

                $sort = 1;
                $keepNames = [];
                foreach ($names as $name) {
                    $name = trim((string) $name);
                    if ($name === '') {
                        continue;
                    }

                    $keepNames[] = $name;

                    HrmsPayScale::query()->updateOrCreate(
                        [
                            'employeeTypeId' => $typeId,
                            'name' => $name,
                        ],
                        [
                            'sortOrder' => $sort++,
                            'status' => 'active',
                        ],
                    );
                }

                // Deactivate rows removed from the canonical list for this type.
                // Empty catalog (e.g. Short Term) deactivates every scale for that type.
                if ($keepNames === []) {
                    HrmsPayScale::query()
                        ->where('employeeTypeId', $typeId)
                        ->update(['status' => 'inactive']);
                } else {
                    HrmsPayScale::query()
                        ->where('employeeTypeId', $typeId)
                        ->whereNotIn('name', $keepNames)
                        ->update(['status' => 'inactive']);
                }
            }
        });

        $this->backfillDesignationPayScaleIds($typeIds);

        $count = HrmsPayScale::query()->where('status', 'active')->count();
        $this->command?->info("Pay scales seeded: {$count} active rows.");
    }

    /**
     * @return array<string, list<string>>
     */
    private function catalogByTypeCode(): array
    {
        $bps = [];
        for ($i = 1; $i <= 22; $i++) {
            $bps[] = 'BPS-'.$i;
        }

        $pps = [];
        foreach ([5, 6, 7, 8, 9] as $n) {
            $pps[] = 'PPS-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        }
        $pps[] = 'Lump-Sum Pay';

        $spps = ['SPPS-I', 'SPPS-II', 'SPPS-III'];

        return [
            HrmsEmployeeTypeCatalog::CODE_REGULAR => $bps,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => $bps,
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_1 => $spps,
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_2 => $pps,
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => [],
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => ['Lump-Sum Pay'],
        ];
    }

    /**
     * @param  array<string, int>  $typeIds
     */
    private function backfillDesignationPayScaleIds(array $typeIds): void
    {
        if (! Schema::hasTable('hrms_designations') || ! Schema::hasColumn('hrms_designations', 'payScaleId')) {
            return;
        }

        HrmsDesignation::query()
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($typeIds): void {
                foreach ($rows as $designation) {
                    /** @var HrmsDesignation $designation */
                    $typeId = (int) ($designation->employeeTypeId ?? 0);
                    if ($typeId <= 0 && Schema::hasTable('hrms_designation_employee_types')) {
                        $typeId = (int) (DB::table('hrms_designation_employee_types')
                            ->where('designationId', $designation->id)
                            ->orderBy('employeeTypeId')
                            ->value('employeeTypeId') ?? 0);
                    }

                    if ((int) ($designation->payScaleId ?? 0) > 0) {
                        continue;
                    }

                    if ($typeId <= 0) {
                        continue;
                    }

                    $grade = '';
                    $code = array_search($typeId, $typeIds, true);
                    if ($code === HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON) {
                        $grade = 'Lump-Sum Pay';
                    }

                    if ($grade === '') {
                        continue;
                    }

                    $payScaleId = HrmsPayScale::idForEmployeeTypeAndName($typeId, $grade);
                    if (! $payScaleId) {
                        continue;
                    }

                    $designation->forceFill([
                        'payScaleId' => $payScaleId,
                    ])->saveQuietly();
                }
            });
    }
}
