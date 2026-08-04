<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAttendanceType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsAttendanceTypesSeeder extends Seeder
{
    /**
     * Canonical attendance statuses used by import sheets, forms, and reports.
     *
     * @var list<array{code: string, name: string, sortOrder: int}>
     */
    public const TYPES = [
        ['code' => HrmsAttendanceType::CODE_PRESENT, 'name' => 'Present', 'sortOrder' => 1],
        ['code' => HrmsAttendanceType::CODE_ABSENT, 'name' => 'Absent', 'sortOrder' => 2],
        ['code' => HrmsAttendanceType::CODE_LATE, 'name' => 'Late', 'sortOrder' => 3],
        ['code' => HrmsAttendanceType::CODE_ON_DUTY, 'name' => 'On-Duty', 'sortOrder' => 4],
        ['code' => HrmsAttendanceType::CODE_TOO_LATE, 'name' => 'Too Late', 'sortOrder' => 5],
        ['code' => HrmsAttendanceType::CODE_OFFICIAL_DUTY, 'name' => 'Official Duty', 'sortOrder' => 6],
        ['code' => HrmsAttendanceType::CODE_EARNED_LEAVE, 'name' => 'Earned Leave', 'sortOrder' => 7],
        ['code' => HrmsAttendanceType::CODE_OFFICIAL_TOUR, 'name' => 'Official Tour', 'sortOrder' => 8],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_attendance_types')) {
            $this->command?->warn('HrmsAttendanceTypesSeeder: hrms_attendance_types table missing.');

            return;
        }

        foreach (self::TYPES as $type) {
            HrmsAttendanceType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ],
            );
        }

        // Soft-disable any types that are no longer in the canonical catalog.
        HrmsAttendanceType::query()
            ->whereNotIn('code', array_column(self::TYPES, 'code'))
            ->update(['status' => 'inactive']);

        $this->command?->info('HrmsAttendanceTypesSeeder: '.count(self::TYPES).' attendance types seeded.');
    }
}
