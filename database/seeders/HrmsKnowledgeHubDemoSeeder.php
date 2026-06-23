<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsKnowledgeArticle;
use Illuminate\Database\Seeder;

class HrmsKnowledgeHubDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (HrmsKnowledgeArticle::query()->exists()) {
            return;
        }

        $articles = [
            [
                'title' => 'Code of Conduct',
                'category' => 'policy',
                'summary' => 'Expected standards of professional behaviour for all staff.',
                'body' => "All employees are expected to maintain the highest standards of integrity, professionalism, and respect in the workplace.\n\nKey points:\n- Treat colleagues, partners, and the public with courtesy.\n- Protect confidential information.\n- Report conflicts of interest promptly to HR.\n- Follow NAVTTC policies on harassment, discrimination, and misuse of authority.",
                'status' => 'published',
                'publishedAt' => now()->subDays(30),
                'sortOrder' => 10,
            ],
            [
                'title' => 'Leave Application Procedure',
                'category' => 'procedure',
                'summary' => 'How to submit and track leave requests through the HRMS portal.',
                'body' => "1. Open Leave from the self-service menu.\n2. Select leave type and proposed dates.\n3. Add a brief reason where required.\n4. Submit for approval — your reporting manager and HR are notified.\n5. Track status on the same page until approved or returned.",
                'status' => 'published',
                'publishedAt' => now()->subDays(14),
                'sortOrder' => 20,
            ],
            [
                'title' => 'Office Hours & Attendance',
                'category' => 'guideline',
                'summary' => 'Standard working hours and attendance marking expectations.',
                'body' => "Standard office hours are 09:00 to 17:00, Monday to Friday.\n\nEach employee must mark attendance daily through the HRMS attendance module. Late arrival after the configured cut-off is recorded as late attendance. Contact your supervisor and HR for approved exceptions.",
                'status' => 'published',
                'publishedAt' => now()->subDays(7),
                'sortOrder' => 30,
            ],
            [
                'title' => 'Draft — Remote Work Policy',
                'category' => 'policy',
                'summary' => 'Under review by HR.',
                'body' => 'This policy is not yet published.',
                'status' => 'draft',
                'publishedAt' => null,
                'sortOrder' => 40,
            ],
        ];

        foreach ($articles as $article) {
            HrmsKnowledgeArticle::query()->create($article);
        }
    }
}
