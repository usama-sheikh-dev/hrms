<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_designations')) {
            Schema::table('hrms_designations', function (Blueprint $table) {
                if (! Schema::hasColumn('hrms_designations', 'payScaleLabel')) {
                    $table->string('payScaleLabel', 50)->nullable()->after('name');
                }
                if (! Schema::hasColumn('hrms_designations', 'allowsTimeScale')) {
                    $table->boolean('allowsTimeScale')->default(false)->after('payScaleLabel');
                }
                if (! Schema::hasColumn('hrms_designations', 'projectId')) {
                    $table->foreignId('projectId')
                        ->nullable()
                        ->after('allowsTimeScale')
                        ->constrained('hrms_position_projects')
                        ->cascadeOnUpdate()
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('hrms_designation_employee_types')) {
            Schema::create('hrms_designation_employee_types', function (Blueprint $table) {
                $table->foreignId('designationId')
                    ->constrained('hrms_designations')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('employeeTypeId')
                    ->constrained('hrms_employee_types')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->primary(['designationId', 'employeeTypeId']);
            });
        }

        // Backfill from existing position links (one-time data move; UI will use designations only).
        if (
            Schema::hasTable('hrms_designations')
            && Schema::hasTable('hrms_positions')
            && Schema::hasTable('hrms_position_employee_types')
            && Schema::hasTable('hrms_designation_employee_types')
        ) {
            $designations = DB::table('hrms_designations')
                ->whereNotNull('positionId')
                ->get(['id', 'positionId']);

            foreach ($designations as $designation) {
                $position = DB::table('hrms_positions')->where('id', $designation->positionId)->first();
                if ($position) {
                    DB::table('hrms_designations')->where('id', $designation->id)->update([
                        'payScaleLabel' => $position->payScaleLabel,
                        'allowsTimeScale' => (bool) $position->allowsTimeScale,
                        'projectId' => $position->projectId,
                        'updatedAt' => now(),
                    ]);
                }

                $typeIds = DB::table('hrms_position_employee_types')
                    ->where('positionId', $designation->positionId)
                    ->pluck('employeeTypeId');

                foreach ($typeIds as $typeId) {
                    DB::table('hrms_designation_employee_types')->insertOrIgnore([
                        'designationId' => $designation->id,
                        'employeeTypeId' => $typeId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_designation_employee_types');

        if (Schema::hasTable('hrms_designations')) {
            Schema::table('hrms_designations', function (Blueprint $table) {
                if (Schema::hasColumn('hrms_designations', 'projectId')) {
                    $table->dropConstrainedForeignId('projectId');
                }
                $drop = array_values(array_filter([
                    Schema::hasColumn('hrms_designations', 'payScaleLabel') ? 'payScaleLabel' : null,
                    Schema::hasColumn('hrms_designations', 'allowsTimeScale') ? 'allowsTimeScale' : null,
                ]));
                if ($drop !== []) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
