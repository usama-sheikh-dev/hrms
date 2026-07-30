<?php

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $dplId = HrmsEmployeeType::query()->where('code', 'dpl')->value('id');
        if (! $dplId) {
            return;
        }

        $regularId = HrmsEmployeeType::query()->where('code', 'regular')->value('id');

        if ($regularId && \Illuminate\Support\Facades\Schema::hasTable('hrms_employees')) {
            HrmsEmployee::query()
                ->where('employeeTypeId', $dplId)
                ->update(['employeeTypeId' => $regularId]);
        }

        HrmsEmployeeType::query()->whereKey($dplId)->delete();
    }

    public function down(): void
    {
        // Legacy DPL type is not restored.
    }
};
