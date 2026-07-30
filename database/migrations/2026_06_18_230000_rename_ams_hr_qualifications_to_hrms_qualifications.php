<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_qualifications')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'qualificationId')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['qualificationId']);
                } catch (\Throwable) {
                    //
                }
            });
        }

        if (Schema::hasTable('ams_hr_qualifications')) {
            Schema::rename('ams_hr_qualifications', 'hrms_qualifications');
        }

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'qualificationId')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->foreign('qualificationId')
                    ->references('id')
                    ->on('hrms_qualifications')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};
