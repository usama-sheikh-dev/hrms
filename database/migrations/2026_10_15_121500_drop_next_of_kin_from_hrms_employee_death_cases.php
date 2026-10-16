<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_death_cases')) {
            return;
        }

        Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinName')) {
                $table->dropColumn('nextOfKinName');
            }
            if (Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinRelation')) {
                $table->dropColumn('nextOfKinRelation');
            }
            if (Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinContact')) {
                $table->dropColumn('nextOfKinContact');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_death_cases')) {
            return;
        }

        Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinName')) {
                $table->string('nextOfKinName', 255)->nullable()->after('caseReference');
            }
            if (! Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinRelation')) {
                $table->string('nextOfKinRelation', 100)->nullable()->after('nextOfKinName');
            }
            if (! Schema::hasColumn('hrms_employee_death_cases', 'nextOfKinContact')) {
                $table->string('nextOfKinContact', 50)->nullable()->after('nextOfKinRelation');
            }
        });
    }
};
