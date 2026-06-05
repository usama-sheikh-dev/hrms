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

        $wing = Schema::hasTable('hrms_org_wings')
            ? DB::table('hrms_org_wings')->where('status', 'active')->orderBy('sortOrder')->orderBy('id')->first()
            : null;

        if ($wing === null && Schema::hasTable('hrms_org_wings')) {
            $wing = DB::table('hrms_org_wings')->orderBy('id')->first();
        }

        if ($wing === null) {
            if ($this->command) {
                $this->command->warn('HrmsRecruitmentDemoSeeder: no organogram wing found. Run HrmsOrgUnitsSeeder first.');
            }

            return;
        }

        $orgWingId = (int) $wing->id;
        $postedBy = (int) (DB::table('login')->orderBy('loginId')->value('loginId') ?? 1);

        DB::transaction(function () use ($orgWingId, $postedBy): void {
            $this->purgePreviousDemo();

            $this->insertJob($orgWingId, $postedBy, [
                'jobCode' => 'JOB-'.now()->format('Y').'-0001',
                'title' => self::JOB_TITLE_PREFIX.'Training Specialist (NVQF)',
                'bps' => '17',
                'positionsCount' => 2,
                'location' => 'Islamabad (HQ)',
                'employmentType' => 'Regular',
                'experienceLevel' => 'Mid level',
                'minimumExperienceYears' => 2,
                'closesAt' => now()->addDays(45)->toDateString(),
                'status' => 'open',
                'publishedAt' => now()->subDays(3),
                'applicationEmail' => 'careers@navttc.gov.pk',
                'publishChannelJobPortal' => true,
                'publishChannelNavttc' => true,
                'publishChannelMedia' => false,
                'summary' => 'Lead NVQF-aligned training delivery and quality assurance for regional training centres.',
                'responsibilities' => "• Plan and deliver competency-based training sessions\n• Maintain session materials and attendance records\n• Support assessors during practical evaluations\n• Report training outcomes to the regional coordinator",
                'requirements' => "• Bachelor's degree in education, TVET, or a related field\n• Minimum 2 years of training or facilitation experience\n• Strong communication and documentation skills",
                'qualifications' => "• Relevant teaching or training certification is an advantage\n• Familiarity with NAVTTC competency standards",
                'preferredSkills' => 'MS Office, LMS tools, report writing, stakeholder coordination',
                'benefits' => 'Medical allowance, transport as per policy, professional development budget',
            ]);

            $this->insertJob($orgWingId, $postedBy, [
                'jobCode' => 'JOB-'.now()->format('Y').'-0002',
                'title' => self::JOB_TITLE_PREFIX.'Lead Assessor (Contract)',
                'bps' => '18',
                'positionsCount' => 1,
                'location' => 'Lahore Regional Office',
                'employmentType' => 'Contract',
                'experienceLevel' => 'Senior',
                'minimumExperienceYears' => 5,
                'closesAt' => now()->addDays(21)->toDateString(),
                'status' => 'open',
                'publishedAt' => now()->subDays(7),
                'applicationEmail' => 'assessments@navttc.gov.pk',
                'publishChannelJobPortal' => true,
                'publishChannelNavttc' => false,
                'publishChannelMedia' => true,
                'summary' => 'Lead assessment panels and mentor junior assessors for institute evaluation cycles.',
                'responsibilities' => "• Chair assessment panels for institute visits\n• Review evidence packs and scoring rubrics\n• Mentor junior assessors and provide feedback\n• Submit consolidated assessment reports on schedule",
                'requirements' => "• Master's degree or equivalent professional qualification\n• 5+ years of assessment or quality assurance experience\n• Ability to travel for field visits",
                'qualifications' => 'Certification in quality assurance or vocational assessment',
                'preferredSkills' => 'Panel moderation, audit documentation, conflict resolution',
                'benefits' => 'Contract renewal subject to performance, field visit per diem',
            ]);

            $this->insertJob($orgWingId, $postedBy, [
                'jobCode' => 'JOB-'.now()->format('Y').'-0003',
                'title' => self::JOB_TITLE_PREFIX.'HR Internship (Summer)',
                'bps' => '11',
                'positionsCount' => 4,
                'location' => 'Islamabad (HQ)',
                'employmentType' => 'Internship',
                'experienceLevel' => 'Entry level',
                'minimumExperienceYears' => 0,
                'closesAt' => now()->addDays(60)->toDateString(),
                'status' => 'draft',
                'publishedAt' => null,
                'applicationEmail' => 'internships@navttc.gov.pk',
                'publishChannelJobPortal' => true,
                'publishChannelNavttc' => true,
                'publishChannelMedia' => true,
                'summary' => 'Support HR operations, recruitment coordination, and employee records during the summer intake.',
                'responsibilities' => "• Assist with leave and attendance record keeping\n• Support recruitment screening and interview scheduling\n• Maintain employee document folders\n• Prepare routine HR reports under supervision",
                'requirements' => 'Currently enrolled in HR, business administration, or a related degree program.',
                'qualifications' => 'Strong organizational skills and basic knowledge of MS Excel',
                'preferredSkills' => 'Attention to detail, professional email communication',
                'benefits' => 'Certificate of completion, mentorship from HR team',
            ]);

            $this->insertJob($orgWingId, $postedBy, [
                'jobCode' => 'JOB-'.now()->format('Y').'-0004',
                'title' => self::JOB_TITLE_PREFIX.'Deputy Director (Monitoring)',
                'bps' => '19',
                'positionsCount' => 1,
                'location' => 'Karachi Regional Office',
                'employmentType' => 'Deputation',
                'experienceLevel' => 'Executive',
                'minimumExperienceYears' => 10,
                'closesAt' => now()->addDays(14)->toDateString(),
                'status' => 'on_hold',
                'publishedAt' => now()->subDays(14),
                'applicationEmail' => 'hr.admin@navttc.gov.pk',
                'publishChannelJobPortal' => true,
                'publishChannelNavttc' => false,
                'publishChannelMedia' => false,
                'summary' => 'Oversee monitoring of training provider compliance and performance dashboards.',
                'responsibilities' => "• Supervise monitoring teams across assigned regions\n• Approve field visit schedules and escalation reports\n• Present monthly compliance summaries to management",
                'requirements' => 'Government service experience at BPS-18 or equivalent with monitoring background.',
                'qualifications' => 'Postgraduate degree in public administration or related discipline',
                'preferredSkills' => 'Policy interpretation, data-driven reporting, team leadership',
                'benefits' => 'As per government deputation rules',
            ]);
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function insertJob(int $orgWingId, int $postedBy, array $attributes): void
    {
        $summary = trim((string) ($attributes['summary'] ?? ''));

        HrmsJob::query()->create(array_merge([
            'orgWingId' => $orgWingId,
            'postedBy' => $postedBy,
            'description' => $summary !== '' ? $summary : null,
        ], $attributes));
    }
}
