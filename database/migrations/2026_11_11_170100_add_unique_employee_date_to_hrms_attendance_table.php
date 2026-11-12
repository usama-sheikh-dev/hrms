<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harden Access sync natural key: one attendance row per employee per date.
 * Skips adding the unique index when duplicate (employeeId, attendanceDate) rows already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        $indexExists = collect(DB::select('SHOW INDEX FROM `hrms_attendance`'))
            ->contains(fn ($row): bool => ($row->Key_name ?? '') === 'hrms_attendance_employee_date_unique');

        if ($indexExists) {
            return;
        }

        $duplicateCount = (int) DB::table('hrms_attendance')
            ->selectRaw('COUNT(*) as c')
            ->whereNotNull('employeeId')
            ->groupBy('employeeId', 'attendanceDate')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        if ($duplicateCount > 0) {
            return;
        }

        Schema::table('hrms_attendance', function (Blueprint $table): void {
            $table->unique(['employeeId', 'attendanceDate'], 'hrms_attendance_employee_date_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        $indexExists = collect(DB::select('SHOW INDEX FROM `hrms_attendance`'))
            ->contains(fn ($row): bool => ($row->Key_name ?? '') === 'hrms_attendance_employee_date_unique');

        if (! $indexExists) {
            return;
        }

        Schema::table('hrms_attendance', function (Blueprint $table): void {
            $table->dropUnique('hrms_attendance_employee_date_unique');
        });
    }
};
