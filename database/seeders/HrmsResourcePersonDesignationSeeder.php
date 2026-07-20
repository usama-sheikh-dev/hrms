<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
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
            $designation = HrmsDesignation::query()
                ->whereNull('projectId')
                ->whereRaw('LOWER(name) = ?', ['resource persons'])
                ->orderBy('id')
                ->first();

            $payload = [
                'name' => 'Resource Persons',
                'projectId' => null,
                'payScaleLabel' => null,
                'allowsTimeScale' => false,
                'level' => null,
                'status' => 'active',
            ];

            if ($designation) {
                $designation->fill($payload)->save();
            } else {
                $designation = HrmsDesignation::query()->create($payload);
            }

            if (! Schema::hasTable('hrms_designation_employee_types')) {
                return;
            }

            DB::table('hrms_designation_employee_types')
                ->where('employeeTypeId', $typeId)
                ->delete();

            DB::table('hrms_designation_employee_types')->insertOrIgnore([
                'designationId' => (int) $designation->getKey(),
                'employeeTypeId' => $typeId,
            ]);
        });

        $this->command?->info('Resource Persons designation linked to Resource Person employment type.');
    }
}
