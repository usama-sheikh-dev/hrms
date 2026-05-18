<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsOnboardingTask;
use Illuminate\Database\Seeder;

class HrmsOnboardingTasksSeeder extends Seeder
{
    public function run(): void
    {
        $tasks = [
            'Upload CNIC / national ID',
            'Assign system access',
            'Complete employee profile',
            'Sign employment agreement',
            'Bank account for payroll',
            'Emergency contact on file',
        ];

        foreach ($tasks as $name) {
            HrmsOnboardingTask::query()->updateOrCreate(
                ['name' => $name],
                ['isDefault' => true]
            );
        }
    }
}
