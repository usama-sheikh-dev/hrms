<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAttendanceType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsAttendanceTypesSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, sortOrder: int}>
     */
    public const TYPES = [
        ['code' => HrmsAttendanceType::CODE_PRESENT, 'name' => 'Present', 'sortOrder' => 1],
        ['code' => HrmsAttendanceType::CODE_ABSENT, 'name' => 'Absent', 'sortOrder' => 2],
        ['code' => HrmsAttendanceType::CODE_LATE, 'name' => 'Late', 'sortOrder' => 3],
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

        // Soft-disable legacy sheet statuses if they were ever inserted.
        HrmsAttendanceType::query()
            ->whereNotIn('code', array_column(self::TYPES, 'code'))
            ->update(['status' => 'inactive']);

        $this->command?->info('HrmsAttendanceTypesSeeder: '.count(self::TYPES).' attendance types seeded.');
    }
}
