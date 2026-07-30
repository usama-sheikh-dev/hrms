<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the legacy positions catalog (replaced by designations).
 * Keeps hrms_projects (still used for PSDP / Short Term).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_postings')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table) {
                if (Schema::hasColumn('hrms_employee_postings', 'postingSlotId')) {
                    $table->dropConstrainedForeignId('postingSlotId');
                }
                if (Schema::hasColumn('hrms_employee_postings', 'chargePositionId')) {
                    $table->dropConstrainedForeignId('chargePositionId');
                }
                if (Schema::hasColumn('hrms_employee_postings', 'positionId')) {
                    $table->dropConstrainedForeignId('positionId');
                }
            });
        }

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'positionId')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->dropConstrainedForeignId('positionId');
            });
        }

        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'positionId')) {
            Schema::table('hrms_designations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('positionId');
            });
        }

        Schema::dropIfExists('hrms_posting_slots');
        Schema::dropIfExists('hrms_position_employee_types');
        Schema::dropIfExists('hrms_positions');
    }

    public function down(): void
    {
        // Legacy positions catalog is not restored. Re-run older migrations / seeders if needed.
    }
};
