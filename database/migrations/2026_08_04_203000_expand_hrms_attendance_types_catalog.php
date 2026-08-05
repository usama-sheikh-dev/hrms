<?php

declare(strict_types=1);

use Database\Seeders\HrmsAttendanceTypesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensure sheet attendance statuses (On-Duty, Too Late, Official Duty, etc.)
 * exist for environments that already ran the original 3-type migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_attendance_types')) {
            return;
        }

        $now = now();

        foreach (HrmsAttendanceTypesSeeder::TYPES as $type) {
            $existing = DB::table('hrms_attendance_types')
                ->where('code', $type['code'])
                ->first();

            if ($existing) {
                DB::table('hrms_attendance_types')
                    ->where('code', $type['code'])
                    ->update([
                        'name' => $type['name'],
                        'sortOrder' => $type['sortOrder'],
                        'status' => 'active',
                        'updatedAt' => $now,
                    ]);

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

    public function down(): void
    {
        if (! Schema::hasTable('hrms_attendance_types')) {
            return;
        }

        $extraCodes = [
            'on_duty',
            'too_late',
            'official_duty',
            'earned_leave',
            'official_tour',
        ];

        DB::table('hrms_attendance_types')
            ->whereIn('code', $extraCodes)
            ->update(['status' => 'inactive', 'updatedAt' => now()]);
    }
};
