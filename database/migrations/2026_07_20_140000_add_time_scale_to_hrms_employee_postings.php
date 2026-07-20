<?php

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
            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleEnabled')) {
                $table->boolean('timeScaleEnabled')->default(false)->after('duration');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleBps')) {
                $table->unsignedSmallInteger('timeScaleBps')->nullable()->after('timeScaleEnabled');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'timeScaleDate')) {
                $table->date('timeScaleDate')->nullable()->after('timeScaleBps');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('hrms_employee_postings', 'timeScaleEnabled') ? 'timeScaleEnabled' : null,
                Schema::hasColumn('hrms_employee_postings', 'timeScaleBps') ? 'timeScaleBps' : null,
                Schema::hasColumn('hrms_employee_postings', 'timeScaleDate') ? 'timeScaleDate' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
