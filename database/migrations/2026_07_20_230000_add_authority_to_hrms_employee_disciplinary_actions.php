<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'authority')) {
                $table->string('authority', 255)->nullable()->after('orderReference');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_disciplinary_actions', 'authority')) {
                $table->dropColumn('authority');
            }
        });
    }
};
