<?php

declare(strict_types=1);

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\HrmsDesignationPlacement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Align employee.roleLevelCode with designation Org Type (HQ seats).
 * Designations without Org Type become ROLE_EMPLOYEE (non-HQ / sanctioned-strength path).
 * Placement FKs are left unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'roleLevelCode')) {
            return;
        }

        if (! Schema::hasTable('hrms_designations') || ! Schema::hasColumn('hrms_designations', 'orgTypeId')) {
            return;
        }

        HrmsEmployee::query()
            ->whereNotNull('designationId')
            ->orderBy('id')
            ->chunkById(100, function ($employees): void {
                $designationIds = $employees->pluck('designationId')->filter()->unique()->values()->all();
                $designations = HrmsDesignation::query()
                    ->with('orgType')
                    ->whereIn('id', $designationIds)
                    ->get()
                    ->keyBy('id');

                foreach ($employees as $employee) {
                    $designation = $designations->get((int) $employee->designationId);
                    if (! $designation) {
                        continue;
                    }

                    $resolved = HrmsDesignationPlacement::roleLevelCodeForDesignation($designation);
                    if ($resolved === null || $resolved === (string) $employee->roleLevelCode) {
                        continue;
                    }

                    $employee->roleLevelCode = $resolved;
                    $employee->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        // Irreversible data sync — role codes were derived; no prior values stored.
    }
};
