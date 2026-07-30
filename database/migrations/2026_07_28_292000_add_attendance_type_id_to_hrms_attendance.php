<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        if (! Schema::hasColumn('hrms_attendance', 'attendanceTypeId')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->foreignId('attendanceTypeId')
                    ->nullable()
                    ->after('status')
                    ->constrained('hrms_attendance_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('hrms_attendance_types')) {
            return;
        }

        $this->ensureDefaultAttendanceTypes();

        $types = DB::table('hrms_attendance_types')
            ->where('status', 'active')
            ->get(['id', 'code', 'name']);

        if ($types->isEmpty()) {
            return;
        }

        $byCode = [];
        $byName = [];
        foreach ($types as $type) {
            $byCode[strtolower((string) $type->code)] = (int) $type->id;
            $byName[strtolower((string) $type->name)] = (int) $type->id;
        }

        $absentId = $byCode['absent'] ?? $byName['absent'] ?? null;
        $presentId = $byCode['present'] ?? $byName['present'] ?? null;
        $lateId = $byCode['late'] ?? $byName['late'] ?? null;

        if ($absentId) {
            DB::table('hrms_attendance')
                ->whereNull('attendanceTypeId')
                ->whereRaw("LOWER(TRIM(status)) = 'absent'")
                ->update(['attendanceTypeId' => $absentId]);
        }

        if ($presentId) {
            DB::table('hrms_attendance')
                ->whereNull('attendanceTypeId')
                ->whereRaw("LOWER(TRIM(status)) = 'present'")
                ->update(['attendanceTypeId' => $presentId]);
        }

        if ($lateId) {
            DB::table('hrms_attendance')
                ->whereNull('attendanceTypeId')
                ->whereRaw("LOWER(TRIM(status)) = 'late'")
                ->update(['attendanceTypeId' => $lateId]);
        }

        // Any remaining rows without a type → Absent (or first available).
        $fallbackId = $absentId ?? (int) $types->first()->id;
        DB::table('hrms_attendance')
            ->whereNull('attendanceTypeId')
            ->update(['attendanceTypeId' => $fallbackId]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_attendance') || ! Schema::hasColumn('hrms_attendance', 'attendanceTypeId')) {
            return;
        }

        Schema::table('hrms_attendance', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('attendanceTypeId');
        });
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
};
