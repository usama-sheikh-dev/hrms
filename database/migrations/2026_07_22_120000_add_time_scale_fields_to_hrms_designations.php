<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_designations', 'timeScaleBps')) {
                $table->unsignedSmallInteger('timeScaleBps')->nullable()->after('allowsTimeScale');
            }
            if (! Schema::hasColumn('hrms_designations', 'timeScaleDate')) {
                $table->date('timeScaleDate')->nullable()->after('timeScaleBps');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_designations', 'timeScaleDate')) {
                $table->dropColumn('timeScaleDate');
            }
            if (Schema::hasColumn('hrms_designations', 'timeScaleBps')) {
                $table->dropColumn('timeScaleBps');
            }
        });
    }
};
