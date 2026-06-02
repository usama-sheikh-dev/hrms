<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsPerformanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_performance_goals')) {
            return;
        }

        if (HrmsPerformanceGoal::query()->exists()) {
            return;
        }

        $employees = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('id')
            ->limit(5)
            ->get();

        if ($employees->count() < 2) {
            return;
        }

        $reviewer = $employees->first();
        $reviewee = $employees->skip(1)->first();

        HrmsPerformanceGoal::query()->create([
            'employeeId' => $reviewee->id,
            'title' => 'Complete quarterly reporting pack',
            'description' => 'Submit wing performance summary to HQ.',
            'targetValue' => '1 report',
            'deadline' => now()->addMonths(2)->toDateString(),
            'status' => 'active',
            'createdBy' => null,
        ]);

        HrmsPerformanceReview::query()->create([
            'employeeId' => $reviewee->id,
            'reviewerId' => $reviewer->id,
            'reviewPeriod' => 'Q'.ceil(now()->month / 3).' '.now()->year,
            'score' => 7.50,
            'comments' => 'Meets expectations; continue focus on deliverables.',
            'status' => 'submitted',
            'reviewedAt' => now()->toDateString(),
        ]);
    }
}
