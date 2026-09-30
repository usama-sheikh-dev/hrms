<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsResourcePersonDesignationSeeder extends Seeder
{
    public function run(): void
    {
        $typeId = HrmsEmployeeType::query()->where('code', 'resource_person')->value('id');
        if (! $typeId) {
            $this->command?->warn('Resource Person employee type missing.');

            return;
        }
        $typeId = (int) $typeId;

        DB::transaction(function () use ($typeId): void {
            $canonical = HrmsDesignation::query()
                ->whereNull('projectId')
                ->where(function ($query): void {
                    $query
                        ->whereRaw('LOWER(name) = ?', ['resource person'])
                        ->orWhereRaw('LOWER(name) = ?', ['resource persons']);
                })
                ->orderByRaw("CASE WHEN LOWER(name) = 'resource person' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->first();

            $payload = [
                'name' => 'Resource Person',
                'projectId' => null,
                'payScaleId' => HrmsPayScale::idForEmployeeTypeAndName($typeId, 'Lump-Sum Pay'),
                'payScaleGrade' => 'Lump-Sum Pay',
                'allowsTimeScale' => false,
                'status' => 'active',
                'employeeTypeId' => $typeId,
            ];

            if ($canonical) {
                $canonical->fill($payload)->save();
            } else {
                $canonical = HrmsDesignation::query()->create($payload);
            }

            $canonicalId = (int) $canonical->getKey();

            // Collapse duplicate Resource Person / Resource Persons rows onto the canonical one.
            $duplicateIds = HrmsDesignation::query()
                ->whereNull('projectId')
                ->whereKeyNot($canonicalId)
                ->where(function ($query): void {
                    $query
                        ->whereRaw('LOWER(name) = ?', ['resource person'])
                        ->orWhereRaw('LOWER(name) = ?', ['resource persons']);
                })
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($duplicateIds !== []) {
                if (Schema::hasTable('hrms_employees')) {
                    DB::table('hrms_employees')
                        ->whereIn('designationId', $duplicateIds)
                        ->update(['designationId' => $canonicalId]);
                }

                HrmsDesignation::query()
                    ->whereIn('id', $duplicateIds)
                    ->update(['status' => 'inactive', 'employeeTypeId' => $typeId]);
            }

            if (! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            DB::table('hrms_designation_employee_types')
                ->where('employeeTypeId', $typeId)
                ->whereIn('designationId', array_merge([$canonicalId], $duplicateIds))
                ->delete();

            DB::table('hrms_designation_employee_types')->insertOrIgnore([
                'designationId' => $canonicalId,
                'employeeTypeId' => $typeId,
            ]);
        });

        $this->command?->info('Resource Person designation linked to Resource Person employment type.');
    }
}
