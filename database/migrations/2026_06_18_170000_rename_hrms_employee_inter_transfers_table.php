<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_inter_transfers') && ! Schema::hasTable('hrms_employee_transfers')) {
            Schema::rename('hrms_employee_inter_transfers', 'hrms_employee_transfers');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_employee_transfers') && ! Schema::hasTable('hrms_employee_inter_transfers')) {
            Schema::rename('hrms_employee_transfers', 'hrms_employee_inter_transfers');
        }
    }
};
