<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsPerformanceFeedback;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsPerformanceHierarchy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Demo performance data for assistant.director: team goals/reviews/feedback + own review from DD.
 * Safe to re-run (keyed by demo email / review period).
 */
class HrmsAdPerformanceDemoSeeder extends Seeder
{
    private const AD_EMAIL = 'assistant.director@hrms.demo';

    private const DD_EMAIL = 'deputy.director@hrms.demo';

    public function run(): void
    {
        if (! Schema::hasTable('hrms_performance_reviews')) {
            return;
        }

        $ad = HrmsEmployee::query()->where('email', self::AD_EMAIL)->first();
        if (! $ad) {
            if ($this->command) {
                $this->command->warn('Run HrmsHierarchyDemoLoginSeeder first (assistant.director missing).');
            }

            return;
        }

        $dd = HrmsEmployee::query()->where('email', self::DD_EMAIL)->first();

        $this->ensureSubordinates($ad);

        $period = 'Q'.ceil(now()->month / 3).' '.now()->year;

        if ($dd) {
            $this->seedReviewForEmployee(
                employeeId: (int) $ad->id,
                reviewerId: (int) $dd->id,
                period: $period,
                score: 8.25,
                comments: 'Strong coordination with DD office; continue mentoring junior staff.',
                status: 'submitted',
            );

            HrmsPerformanceGoal::query()->updateOrCreate(
                [
                    'employeeId' => $ad->id,
                    'title' => 'NSIS unit monthly reporting',
                ],
                [
                    'description' => 'Compile and submit NSIS progress report to Deputy Director.',
                    'targetValue' => '1 report / month',
                    'deadline' => now()->addMonth()->toDateString(),
                    'status' => 'active',
                    'createdBy' => null,
                ],
            );
        }

        $subordinates = HrmsPerformanceHierarchy::manageableEmployees((int) $ad->id);

        $samples = [
            [
                'goalTitle' => 'Complete file digitization backlog',
                'target' => '500 files',
                'reviewScore' => 7.75,
                'reviewComments' => 'Good progress on records; improve turnaround on urgent requests.',
                'feedback' => 'Keep up the structured approach to daily tasks.',
            ],
            [
                'goalTitle' => 'Support NSIS stakeholder meetings',
                'target' => '4 meetings',
                'reviewScore' => 8.00,
                'reviewComments' => 'Reliable support during Q1 consultations.',
                'feedback' => 'Excellent minute-taking and follow-up.',
            ],
            [
                'goalTitle' => 'Data entry accuracy target',
                'target' => '98% accuracy',
                'reviewScore' => 7.50,
                'reviewComments' => 'Meets accuracy standards; minor delays on peak days.',
                'feedback' => 'Focus on double-checking batch entries.',
            ],
        ];

        foreach ($subordinates->values() as $index => $employee) {
            $sample = $samples[$index % count($samples)];

            HrmsPerformanceGoal::query()->updateOrCreate(
                [
                    'employeeId' => $employee->id,
                    'title' => $sample['goalTitle'],
                ],
                [
                    'description' => 'Assigned by Assistant Director for '.$period.'.',
                    'targetValue' => $sample['target'],
                    'deadline' => now()->addMonths(2)->toDateString(),
                    'status' => 'active',
                    'createdBy' => null,
                ],
            );

            $this->seedReviewForEmployee(
                employeeId: (int) $employee->id,
                reviewerId: (int) $ad->id,
                period: $period,
                score: $sample['reviewScore'],
                comments: $sample['reviewComments'],
                status: 'submitted',
            );

            HrmsPerformanceFeedback::query()->updateOrCreate(
                [
                    'employeeId' => $employee->id,
                    'givenBy' => $ad->id,
                    'type' => 'manager',
                    'content' => $sample['feedback'],
                ],
                [
                    'isAnonymous' => false,
                ],
            );

            if ($index === 0) {
                $prevQ = max(1, (int) ceil(now()->month / 3) - 1);
                $this->seedReviewForEmployee(
                    employeeId: (int) $employee->id,
                    reviewerId: (int) $ad->id,
                    period: $period,
                    score: null,
                    comments: 'Draft notes — to be finalized after mid-quarter check-in.',
                    status: 'draft',
                    periodOverride: 'Q'.$prevQ.' '.now()->year.' (draft)',
                );
            }
        }

        HrmsPerformanceFeedback::query()->updateOrCreate(
            [
                'employeeId' => $ad->id,
                'givenBy' => $ad->id,
                'type' => 'self',
                'content' => 'Mid-year self-assessment: supported NSIS deliverables and team coordination.',
            ],
            [
                'isAnonymous' => false,
            ],
        );

        if ($this->command) {
            $this->command->info('Assistant Director performance demo seeded.');
            $this->command->line('  Team members: '.$subordinates->count());
            $this->command->line('  Log in as assistant.director / 11223344 → Performance & My performance');
        }
    }

    private function ensureSubordinates(HrmsEmployee $ad): void
    {
        $existing = HrmsPerformanceHierarchy::manageableEmployees((int) $ad->id);
        if ($existing->count() >= 2) {
            return;
        }

        $placement = [
            'orgHeadId' => $ad->orgHeadId,
            'orgWingId' => $ad->orgWingId,
            'orgSectionId' => $ad->orgSectionId,
            'orgSubSection1Id' => $ad->orgSubSection1Id,
            'orgSubSection2Id' => $ad->orgSubSection2Id,
            'departmentId' => $ad->departmentId,
            'employeeTypeId' => $ad->employeeTypeId,
            'managerId' => $ad->id,
            'joiningDate' => now()->subYear()->toDateString(),
            'status' => 'active',
            'isActive' => true,
        ];

        $extras = [
            [
                'code' => 'DEMO-DEO',
                'email' => 'demo.deo.nsis@hrms.demo',
                'firstName' => 'Demo',
                'lastName' => 'DEO (NSIS)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
                'designationId' => $ad->designationId,
            ],
            [
                'code' => 'DEMO-STENO',
                'email' => 'demo.steno.nsis@hrms.demo',
                'firstName' => 'Demo',
                'lastName' => 'Stenotypist (NSIS)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationId' => $ad->designationId,
            ],
        ];

        foreach ($extras as $row) {
            if (HrmsEmployee::query()->where('email', $row['email'])->exists()) {
                continue;
            }

            HrmsEmployee::query()->create([
                ...$placement,
                'employeeCode' => $row['code'],
                'firstName' => $row['firstName'],
                'lastName' => $row['lastName'],
                'email' => $row['email'],
                'phone' => '03009876543',
                'roleLevelCode' => $row['roleLevelCode'],
                'designationId' => $row['designationId'],
            ]);
        }
    }

    private function seedReviewForEmployee(
        int $employeeId,
        int $reviewerId,
        string $period,
        ?float $score,
        string $comments,
        string $status,
        ?string $periodOverride = null,
    ): void {
        $periodKey = $periodOverride ?? $period;

        HrmsPerformanceReview::query()->updateOrCreate(
            [
                'employeeId' => $employeeId,
                'reviewerId' => $reviewerId,
                'reviewPeriod' => $periodKey,
            ],
            [
                'score' => $score,
                'comments' => $comments,
                'status' => $status,
                'reviewedAt' => $status === 'draft' ? null : now()->toDateString(),
            ],
        );
    }
}
