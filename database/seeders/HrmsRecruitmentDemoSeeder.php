<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsCandidate;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeOnboarding;
use App\Models\HrmsInterview;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Models\HrmsOnboardingTask;
use App\Services\Hrms\HrmsEmployeeOnboardingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo data for recruitment pipeline, interviews, and onboarding checklist UIs.
 * Safe to re-run: removes rows tagged by title prefix "DEMO HRMS —" and candidates with @hrms-recruit-demo.local.
 */
class HrmsRecruitmentDemoSeeder extends Seeder
{
    private const JOB_TITLE_PREFIX = 'DEMO HRMS — ';

    private const CANDIDATE_EMAIL_DOMAIN = '@hrms-recruit-demo.local';

    public function run(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            if ($this->command) {
                $this->command->warn('HrmsRecruitmentDemoSeeder: hrms_jobs missing. Run migrations first.');
            }

            return;
        }

        $this->call(HrmsOnboardingTasksSeeder::class);

        $dept = HrmsJob::query()->getConnection()->getSchemaBuilder()->hasTable('hrms_departments')
            ? DB::table('hrms_departments')->where('status', 'active')->orderBy('id')->first()
            : null;

        if ($dept === null) {
            $dept = DB::table('hrms_departments')->orderBy('id')->first();
        }

        if ($dept === null) {
            if ($this->command) {
                $this->command->warn('HrmsRecruitmentDemoSeeder: no department found. Create a department first.');
            }

            return;
        }

        $departmentId = (int) $dept->id;
        $postedBy = (int) (DB::table('login')->orderBy('loginId')->value('loginId') ?? 1);

        DB::transaction(function () use ($departmentId, $postedBy): void {
            $this->purgePreviousDemo();

            $jobIds = [];

            $jobIds['training'] = $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'Training Specialist (NVQF)',
                'open',
                'Deliver training sessions and maintain session materials.',
                'Experience in adult education or TVET preferred.',
                'Mid',
                2
            );

            $jobIds['assessor'] = $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'Lead Assessor (Contract)',
                'open',
                'Lead assessment panels and mentor junior assessors.',
                'Relevant qualification and 3+ years assessment experience.',
                'Senior',
                1
            );

            $jobIds['intern'] = $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'HR Internship (Summer)',
                'draft',
                'Support HR operations and recruitment coordination.',
                'Currently enrolled in a relevant degree program.',
                'Entry',
                4
            );

            $candidates = [
                ['name' => 'Ali Raza', 'email' => 'ali.raza'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110001'],
                ['name' => 'Nadia Sheikh', 'email' => 'nadia.sheikh'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110002'],
                ['name' => 'Usman Tariq', 'email' => 'usman.tariq'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110003'],
                ['name' => 'Hina Javed', 'email' => 'hina.javed'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110004'],
                ['name' => 'Kamran Iqbal', 'email' => 'kamran.iqbal'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110005'],
                ['name' => 'Sana Mirza', 'email' => 'sana.mirza'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110006'],
                ['name' => 'Waleed Farooq', 'email' => 'waleed.farooq'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110007'],
                ['name' => 'Zara Noor', 'email' => 'zara.noor'.self::CANDIDATE_EMAIL_DOMAIN, 'phone' => '0301-1110008'],
            ];

            $candidateIds = [];
            foreach ($candidates as $c) {
                $candidateIds[] = (int) HrmsCandidate::query()->create($c)->id;
            }

            $apps = [
                [$jobIds['training'], $candidateIds[0], 'applied', 'Applied via careers portal.'],
                [$jobIds['training'], $candidateIds[1], 'shortlisted', 'Strong CV; phone screen positive.'],
                [$jobIds['training'], $candidateIds[2], 'interview', 'Panel interview scheduled.'],
                [$jobIds['training'], $candidateIds[3], 'selected', 'Offer approved — pending onboarding.'],
                [$jobIds['training'], $candidateIds[4], 'rejected', 'Did not meet minimum experience.'],
                [$jobIds['assessor'], $candidateIds[5], 'shortlisted', 'Internal referral.'],
                [$jobIds['assessor'], $candidateIds[6], 'interview', 'Technical interview round.'],
                [$jobIds['intern'], $candidateIds[7], 'applied', 'University placement office.'],
            ];

            $applicationRows = [];
            foreach ($apps as [$jobId, $candidateId, $stage, $notes]) {
                $applicationRows[] = [
                    'id' => (int) HrmsJobApplication::query()->create([
                        'jobId' => $jobId,
                        'candidateId' => $candidateId,
                        'stage' => $stage,
                        'notes' => $notes,
                    ])->id,
                    'stage' => $stage,
                ];
            }

            $interviewer = HrmsEmployee::query()
                ->where('isActive', true)
                ->orderBy('id')
                ->first(['id']);

            if ($interviewer !== null) {
                $interviewerId = (int) $interviewer->id;
                $trainingInterviewAppId = $applicationRows[2]['id'];
                $assessorInterviewAppId = $applicationRows[6]['id'];

                HrmsInterview::query()->create([
                    'applicationId' => $trainingInterviewAppId,
                    'scheduledAt' => now()->addDays(2)->setTime(10, 0),
                    'location' => 'Conference Room A / Teams link in calendar',
                    'interviewerId' => $interviewerId,
                    'status' => 'scheduled',
                    'feedback' => null,
                    'score' => null,
                ]);

                HrmsInterview::query()->create([
                    'applicationId' => $assessorInterviewAppId,
                    'scheduledAt' => now()->addDays(3)->setTime(14, 30),
                    'location' => 'https://meet.example.test/assessor-panel',
                    'interviewerId' => $interviewerId,
                    'status' => 'scheduled',
                    'feedback' => null,
                    'score' => null,
                ]);

                HrmsInterview::query()->create([
                    'applicationId' => $trainingInterviewAppId,
                    'scheduledAt' => now()->subDays(5)->setTime(11, 0),
                    'location' => 'Room 201',
                    'interviewerId' => $interviewerId,
                    'status' => 'completed',
                    'feedback' => 'Good communication skills; recommend proceed to second round.',
                    'score' => 8,
                ]);
            }

            $selectedEmployee = HrmsEmployee::query()
                ->where('email', 'sara.malik@hrms-sample.local')
                ->first();

            if ($selectedEmployee !== null) {
                HrmsJobApplication::query()->whereKey($applicationRows[3]['id'])->update([
                    'convertedEmployeeId' => (int) $selectedEmployee->id,
                ]);
            }

            $this->seedOnboardingDemo($postedBy);
        });

        if ($this->command) {
            $this->command->info('HrmsRecruitmentDemoSeeder: demo jobs, candidates, applications, interviews, and onboarding sample rows are ready.');
        }
    }

    private function purgePreviousDemo(): void
    {
        $jobIds = HrmsJob::query()
            ->where('title', 'like', self::JOB_TITLE_PREFIX.'%')
            ->pluck('id')
            ->all();

        if ($jobIds === []) {
            HrmsCandidate::query()
                ->where('email', 'like', '%'.self::CANDIDATE_EMAIL_DOMAIN)
                ->delete();

            return;
        }

        $applicationIds = HrmsJobApplication::query()
            ->whereIn('jobId', $jobIds)
            ->pluck('id')
            ->all();

        if ($applicationIds !== []) {
            HrmsInterview::query()->whereIn('applicationId', $applicationIds)->delete();
            HrmsJobApplication::query()->whereIn('id', $applicationIds)->delete();
        }

        HrmsJob::query()->whereIn('id', $jobIds)->delete();

        HrmsCandidate::query()
            ->where('email', 'like', '%'.self::CANDIDATE_EMAIL_DOMAIN)
            ->delete();
    }

    private function insertJob(
        int $departmentId,
        int $postedBy,
        string $title,
        string $status,
        string $description,
        string $requirements,
        string $experienceLevel,
        int $positionsCount,
    ): int {
        $job = HrmsJob::query()->create([
            'title' => $title,
            'departmentId' => $departmentId,
            'description' => $description,
            'requirements' => $requirements,
            'experienceLevel' => $experienceLevel,
            'positionsCount' => $positionsCount,
            'status' => $status,
            'postedBy' => $postedBy,
        ]);

        return (int) $job->id;
    }

    private function seedOnboardingDemo(int $loginId): void
    {
        if (! Schema::hasTable('hrms_employee_onboarding') || ! Schema::hasTable('hrms_onboarding_tasks')) {
            return;
        }

        $onboarding = app(HrmsEmployeeOnboardingService::class);

        $employeeIds = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('id')
            ->limit(4)
            ->pluck('id')
            ->all();

        if ($employeeIds === []) {
            return;
        }

        foreach ($employeeIds as $eid) {
            $onboarding->createDefaultChecklistForEmployee((int) $eid);
        }

        $taskIds = HrmsOnboardingTask::query()->orderBy('id')->pluck('id')->all();
        if ($taskIds === []) {
            return;
        }

        $firstEmp = (int) $employeeIds[0];
        $secondEmp = isset($employeeIds[1]) ? (int) $employeeIds[1] : null;

        $markComplete = function (int $employeeId, int $taskIndex) use ($taskIds, $loginId): void {
            if (! isset($taskIds[$taskIndex])) {
                return;
            }
            $taskId = (int) $taskIds[$taskIndex];
            HrmsEmployeeOnboarding::query()
                ->where('employeeId', $employeeId)
                ->where('taskId', $taskId)
                ->update([
                    'status' => 'completed',
                    'completedBy' => $loginId,
                    'completedAt' => now()->subDays(max(1, 5 - $taskIndex)),
                ]);
        };

        $markComplete($firstEmp, 0);
        $markComplete($firstEmp, 1);
        $markComplete($firstEmp, 2);

        if ($secondEmp !== null) {
            $markComplete($secondEmp, 0);
            $markComplete($secondEmp, 3);
        }
    }
}
