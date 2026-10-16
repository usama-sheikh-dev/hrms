<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Rename appointment-period history table to hrms_employee_extensions.
 * Columns and data are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('hrms_employee_appointment_periods')
            && ! Schema::hasTable('hrms_employee_extensions')
        ) {
            Schema::rename('hrms_employee_appointment_periods', 'hrms_employee_extensions');
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('hrms_employee_extensions')
            && ! Schema::hasTable('hrms_employee_appointment_periods')
        ) {
            Schema::rename('hrms_employee_extensions', 'hrms_employee_appointment_periods');
        }
    }
};
