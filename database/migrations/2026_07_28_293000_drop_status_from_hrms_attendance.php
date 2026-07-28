<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * attendanceTypeId is the source of truth — drop redundant status text column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        // Ensure every row has a type before making the FK required / dropping status.
        if (
            Schema::hasColumn('hrms_attendance', 'attendanceTypeId')
            && Schema::hasTable('hrms_attendance_types')
        ) {
            $absentId = DB::table('hrms_attendance_types')
                ->where('code', 'absent')
                ->value('id');

            if ($absentId) {
                DB::table('hrms_attendance')
                    ->whereNull('attendanceTypeId')
                    ->update(['attendanceTypeId' => (int) $absentId]);
            }

            // Drop FK first — MySQL blocks NOT NULL while FK uses ON DELETE SET NULL.
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->dropForeign(['attendanceTypeId']);
            });

            DB::statement('ALTER TABLE `hrms_attendance` MODIFY `attendanceTypeId` BIGINT UNSIGNED NOT NULL');

            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->foreign('attendanceTypeId')
                    ->references('id')
                    ->on('hrms_attendance_types')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        if (Schema::hasColumn('hrms_attendance', 'status')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->dropColumn('status');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        if (! Schema::hasColumn('hrms_attendance', 'status')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->string('status', 50)->nullable()->after('totalHours');
            });
        }

        if (
            Schema::hasColumn('hrms_attendance', 'attendanceTypeId')
            && Schema::hasTable('hrms_attendance_types')
        ) {
            $types = DB::table('hrms_attendance_types')->get(['id', 'name']);
            foreach ($types as $type) {
                DB::table('hrms_attendance')
                    ->where('attendanceTypeId', $type->id)
                    ->update(['status' => $type->name]);
            }

            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->dropForeign(['attendanceTypeId']);
            });

            DB::statement('ALTER TABLE `hrms_attendance` MODIFY `attendanceTypeId` BIGINT UNSIGNED NULL');

            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->foreign('attendanceTypeId')
                    ->references('id')
                    ->on('hrms_attendance_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }
};
