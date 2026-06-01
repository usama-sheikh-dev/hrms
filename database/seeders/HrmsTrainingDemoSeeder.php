<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsTrainingEnrollment;
use App\Models\HrmsTrainingProgram;
use App\Models\HrmsTrainingSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsTrainingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_training_programs')) {
            return;
        }

        if (HrmsTrainingProgram::query()->exists()) {
            return;
        }

        $trainer = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('id')
            ->first();

        $programs = [
            [
                'title' => 'Leadership for Public Sector',
                'description' => 'Management skills for government officers.',
                'durationHours' => 40,
                'status' => 'active',
            ],
            [
                'title' => 'Excel for HR Analytics',
                'description' => 'Spreadsheets, pivots, and HR dashboards.',
                'durationHours' => 16,
                'status' => 'active',
            ],
            [
                'title' => 'Occupational Safety',
                'description' => 'Workplace safety standards and incident reporting.',
                'durationHours' => 8,
                'status' => 'active',
            ],
        ];

        $programIds = [];
        foreach ($programs as $row) {
            $programIds[] = HrmsTrainingProgram::query()->create([
                ...$row,
                'trainerId' => $trainer?->id,
            ])->id;
        }

        $sessionDate = now()->addWeeks(2)->toDateString();
        foreach (array_slice($programIds, 0, 2) as $trainingId) {
            HrmsTrainingSession::query()->create([
                'trainingId' => $trainingId,
                'sessionDate' => $sessionDate,
                'startTime' => '09:00:00',
                'endTime' => '13:00:00',
                'location' => 'Training Room A',
                'trainerId' => $trainer?->id,
                'status' => 'scheduled',
            ]);
        }

        $employee = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('id')
            ->skip(1)
            ->first() ?? $trainer;

        if (! $employee || $programIds === []) {
            return;
        }

        $samples = [
            [$programIds[0], 'assigned'],
            [$programIds[1] ?? $programIds[0], 'in_progress'],
            [$programIds[2] ?? $programIds[0], 'completed', now()->subDays(3)],
        ];

        foreach ($samples as $sample) {
            [$trainingId, $status, $completedAt] = array_pad($sample, 3, null);

            HrmsTrainingEnrollment::query()->create([
                'trainingId' => $trainingId,
                'employeeId' => $employee->id,
                'status' => $status,
                'completedAt' => $completedAt,
            ]);
        }
    }
}
