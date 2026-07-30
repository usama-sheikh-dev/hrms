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

        if (
            Schema::hasColumn('hrms_attendance', 'attendanceTypeId')
            && Schema::hasTable('hrms_attendance_types')
        ) {
            $this->ensureDefaultAttendanceTypes();

            $fallbackId = $this->resolveFallbackAttendanceTypeId();

            if ($fallbackId === null) {
                throw new RuntimeException(
                    'hrms_attendance_types has no rows. Seed attendance types before making attendanceTypeId NOT NULL.'
                );
            }

            // Backfill every NULL so MODIFY NOT NULL cannot fail on existing data.
            DB::table('hrms_attendance')
                ->whereNull('attendanceTypeId')
                ->update(['attendanceTypeId' => $fallbackId]);

            $remainingNulls = (int) DB::table('hrms_attendance')
                ->whereNull('attendanceTypeId')
                ->count();

            if ($remainingNulls > 0) {
                throw new RuntimeException(
                    "Cannot set attendanceTypeId NOT NULL: {$remainingNulls} row(s) still null after backfill."
                );
            }

            // Drop FK first — MySQL blocks NOT NULL while FK uses ON DELETE SET NULL.
            $this->dropAttendanceTypeForeignKey();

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

            $this->dropAttendanceTypeForeignKey();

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

    private function resolveFallbackAttendanceTypeId(): ?int
    {
        $absentId = DB::table('hrms_attendance_types')
            ->where('code', 'absent')
            ->value('id');

        if ($absentId) {
            return (int) $absentId;
        }

        $anyId = DB::table('hrms_attendance_types')->orderBy('id')->value('id');

        return $anyId ? (int) $anyId : null;
    }

    private function ensureDefaultAttendanceTypes(): void
    {
        $now = now();
        $defaults = [
            ['code' => 'present', 'name' => 'Present', 'sortOrder' => 1],
            ['code' => 'absent', 'name' => 'Absent', 'sortOrder' => 2],
            ['code' => 'late', 'name' => 'Late', 'sortOrder' => 3],
        ];

        foreach ($defaults as $type) {
            if (DB::table('hrms_attendance_types')->where('code', $type['code'])->exists()) {
                continue;
            }

            DB::table('hrms_attendance_types')->insert([
                'code' => $type['code'],
                'name' => $type['name'],
                'sortOrder' => $type['sortOrder'],
                'status' => 'active',
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }
    }

    private function dropAttendanceTypeForeignKey(): void
    {
        $database = Schema::getConnection()->getDatabaseName();

        $foreignKeys = DB::select(
            'SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, 'hrms_attendance', 'attendanceTypeId']
        );

        foreach ($foreignKeys as $foreignKey) {
            $name = (string) ($foreignKey->CONSTRAINT_NAME ?? '');
            if ($name === '') {
                continue;
            }

            DB::statement('ALTER TABLE `hrms_attendance` DROP FOREIGN KEY `'.$name.'`');
        }
    }
};
