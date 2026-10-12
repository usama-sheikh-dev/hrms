<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleEndDate')) {
                $table->date('timeScaleEndDate')->nullable()->after('timeScaleDate');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_employee_postings', 'timeScaleEndDate')) {
                $table->dropColumn('timeScaleEndDate');
            }
        });
    }
};
