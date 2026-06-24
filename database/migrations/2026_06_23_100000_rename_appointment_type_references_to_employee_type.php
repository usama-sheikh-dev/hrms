<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sys_permissions')) {
            DB::table('sys_permissions')
                ->where('permissionCode', 'HRMS_APPOINTMENT_TYPES')
                ->update([
                    'permissionCode' => 'HRMS_EMPLOYEE_TYPES',
                    'permissionName' => 'Employee types',
                    'resourcePath' => '/admin/employee-types',
                ]);
        }

        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        if (Schema::hasColumn('hrms_employee_types', 'appointmentNotes')
            && ! Schema::hasColumn('hrms_employee_types', 'employeeTypeNotes')) {
            Schema::table('hrms_employee_types', function (Blueprint $table): void {
                $table->renameColumn('appointmentNotes', 'employeeTypeNotes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sys_permissions')) {
            DB::table('sys_permissions')
                ->where('permissionCode', 'HRMS_EMPLOYEE_TYPES')
                ->update([
                    'permissionCode' => 'HRMS_APPOINTMENT_TYPES',
                    'permissionName' => 'Appointment types',
                    'resourcePath' => '/admin/appointment-types',
                ]);
        }

        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        if (Schema::hasColumn('hrms_employee_types', 'employeeTypeNotes')
            && ! Schema::hasColumn('hrms_employee_types', 'appointmentNotes')) {
            Schema::table('hrms_employee_types', function (Blueprint $table): void {
                $table->renameColumn('employeeTypeNotes', 'appointmentNotes');
            });
        }
    }
};
