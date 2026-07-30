<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
                $table->foreignId('employeeTypeId')
                    ->nullable()
                    ->after('positionId')
                    ->constrained('hrms_employee_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });

        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        $regularTypeId = DB::table('hrms_employee_types')->where('code', 'regular')->value('id');

        $designationIds = DB::table('hrms_designations')
            ->whereNull('employeeTypeId')
            ->pluck('id');

        foreach ($designationIds as $designationId) {
            $typeIds = DB::table('hrms_designation_employee_types')
                ->where('designationId', $designationId)
                ->pluck('employeeTypeId')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if ($typeIds === []) {
                continue;
            }

            $employeeTypeId = (filled($regularTypeId) && in_array((int) $regularTypeId, $typeIds, true))
                ? (int) $regularTypeId
                : $typeIds[0];

            DB::table('hrms_designations')
                ->where('id', $designationId)
                ->update([
                    'employeeTypeId' => $employeeTypeId,
                    'updatedAt' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations') || ! Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employeeTypeId');
        });
    }
};
