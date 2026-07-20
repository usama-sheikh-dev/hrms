<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'degreeName')) {
                $table->string('degreeName', 255)->nullable()->after('qualificationId');
            }
            if (! Schema::hasColumn('hrms_employees', 'technicalQualification')) {
                $after = Schema::hasColumn('hrms_employees', 'degreeName')
                    ? 'degreeName'
                    : 'qualificationId';
                $table->string('technicalQualification', 500)->nullable()->after($after);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            foreach (['technicalQualification', 'degreeName'] as $column) {
                if (Schema::hasColumn('hrms_employees', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
