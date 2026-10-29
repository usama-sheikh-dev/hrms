<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contract (SPPS) is project-scoped (same as Contract PSDP / Short Term).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_contract_spps')) {
            return;
        }

        if (Schema::hasColumn('hrms_employee_contract_spps', 'projectId')) {
            return;
        }

        Schema::table('hrms_employee_contract_spps', function (Blueprint $table): void {
            $table->unsignedBigInteger('projectId')->nullable()->after('employeeId');
            $table->foreign('projectId', 'hrms_employee_contract_spps_projectid_foreign')
                ->references('id')
                ->on('hrms_projects')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_contract_spps')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_contract_spps', 'projectId')) {
            return;
        }

        Schema::table('hrms_employee_contract_spps', function (Blueprint $table): void {
            $table->dropForeign('hrms_employee_contract_spps_projectid_foreign');
            $table->dropColumn('projectId');
        });
    }
};
