<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsJob;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo job postings for the Job Postings module.
 * Safe to re-run: removes rows tagged by title prefix "DEMO HRMS —".
 */
class HrmsRecruitmentDemoSeeder extends Seeder
{
    private const JOB_TITLE_PREFIX = 'DEMO HRMS — ';

    public function run(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            if ($this->command) {
                $this->command->warn('HrmsRecruitmentDemoSeeder: hrms_jobs missing. Run migrations first.');
            }

            return;
        }

        $dept = Schema::hasTable('hrms_departments')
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

            $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'Training Specialist (NVQF)',
                'open',
                'Deliver training sessions and maintain session materials.',
                'Experience in adult education or TVET preferred.',
                'Mid level',
                2,
            );

            $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'Lead Assessor (Contract)',
                'open',
                'Lead assessment panels and mentor junior assessors.',
                'Relevant qualification and 3+ years assessment experience.',
                'Senior',
                1,
            );

            $this->insertJob(
                $departmentId,
                $postedBy,
                self::JOB_TITLE_PREFIX.'HR Internship (Summer)',
                'draft',
                'Support HR operations and administrative coordination.',
                'Currently enrolled in a relevant degree program.',
                'Entry level',
                4,
            );
        });

        if ($this->command) {
            $this->command->info('HrmsRecruitmentDemoSeeder: demo job postings are ready.');
        }
    }

    private function purgePreviousDemo(): void
    {
        $jobIds = HrmsJob::query()
            ->where('title', 'like', self::JOB_TITLE_PREFIX.'%')
            ->pluck('id')
            ->all();

        if ($jobIds === []) {
            return;
        }

        if (Schema::hasTable('hrms_job_applications')) {
            DB::table('hrms_job_applications')->whereIn('jobId', $jobIds)->delete();
        }

        HrmsJob::query()->whereIn('id', $jobIds)->delete();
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
    ): void {
        HrmsJob::query()->create([
            'title' => $title,
            'departmentId' => $departmentId,
            'summary' => $description,
            'description' => $description,
            'requirements' => $requirements,
            'experienceLevel' => $experienceLevel,
            'positionsCount' => $positionsCount,
            'status' => $status,
            'postedBy' => $postedBy,
            'bps' => '17',
            'location' => 'Islamabad (HQ)',
            'employmentType' => 'Regular',
            'closesAt' => now()->addDays(30)->toDateString(),
            'applicationEmail' => $status === 'open' ? 'careers@navttc.gov.pk' : null,
            'publishChannelNavttc' => $status === 'open',
            'publishedAt' => $status === 'open' ? now() : null,
        ]);
    }
}
