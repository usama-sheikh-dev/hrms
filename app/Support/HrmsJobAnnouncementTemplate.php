<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsJob;
use Illuminate\Support\Carbon;

final class HrmsJobAnnouncementTemplate
{
    public static function build(HrmsJob $job): string
    {
        $lines = [
            'NAVTTC — JOB ANNOUNCEMENT',
            str_repeat('═', 40),
            '',
            'Post: '.$job->title,
            'Reference: '.($job->jobCode ?? '—'),
            'BPS scale: '.($job->bps ?? '—'),
            'Vacancies: '.$job->positionsCount,
            'Location: '.($job->location ?: 'As per NAVTTC policy'),
            'Mode of appointment: '.($job->appointmentModeName() !== '' ? $job->appointmentModeName() : '—'),
            'Experience: '.($job->experienceLevelName() !== '' ? $job->experienceLevelName() : '—').(
                $job->minimumExperienceYears !== null
                    ? ' ('.$job->minimumExperienceYears.'+ years)'
                    : ''
            ),
            'Closing date: '.($job->closesAt ? Carbon::parse($job->closesAt)->format('d M Y') : '—'),
            'Status: '.HrmsJobPosting::statusLabel((string) $job->status),
            'Distribution: '.HrmsJobPosting::formatPublishChannelsSummary($job),
            '',
        ];

        if (filled($job->summary)) {
            $lines[] = 'OVERVIEW';
            $lines[] = trim((string) $job->summary);
            $lines[] = '';
        }

        foreach (self::contentSections($job) as $section) {
            if ($section['label'] === 'OVERVIEW') {
                $lines[] = $section['label'];
                $lines[] = $section['lines'][0] ?? '';
                $lines[] = '';

                continue;
            }

            $lines[] = $section['label'];
            $lines[] = implode("\n", $section['lines']);
            $lines[] = '';
        }

        $email = trim((string) ($job->applicationEmail ?? ''));
        $lines[] = 'HOW TO APPLY';
        $lines[] = $email !== ''
            ? 'Send your application with CV and required documents to: '.$email
            : 'Contact HR for application instructions.';
        $lines[] = '';
        $lines[] = 'Published on:';
        foreach (HrmsJobPosting::publishChannelOptions() as $ch) {
            if ($job->{$ch['field']} ?? false) {
                $lines[] = '• '.$ch['label'];
            }
        }
        $lines[] = '';
        $lines[] = '—';
        $lines[] = 'NAVTTC — Job announcement template';

        return implode("\n", $lines);
    }

    public static function experienceLabel(HrmsJob $job): string
    {
        $level = $job->experienceLevelName() !== '' ? $job->experienceLevelName() : '—';

        if ($job->minimumExperienceYears !== null) {
            return $level.' ('.$job->minimumExperienceYears.'+ years)';
        }

        return $level;
    }

    /**
     * @return list<array{label: string, lines: list<string>}>
     */
    public static function contentSections(HrmsJob $job): array
    {
        $sections = [];

        if (filled($job->summary)) {
            $sections[] = [
                'label' => 'OVERVIEW',
                'lines' => [trim((string) $job->summary)],
            ];
        }

        foreach ([
            'KEY RESPONSIBILITIES' => $job->responsibilities,
            'REQUIREMENTS' => $job->requirements,
            'QUALIFICATIONS' => $job->qualifications,
            'PREFERRED SKILLS' => $job->preferredSkills,
            'BENEFITS' => $job->benefits,
        ] as $label => $text) {
            $lines = self::bulletLines((string) ($text ?? ''));
            if ($lines !== []) {
                $sections[] = [
                    'label' => $label,
                    'lines' => $lines,
                ];
            }
        }

        return $sections;
    }

    /**
     * @return list<string>
     */
    private static function bulletLines(string $text): array
    {
        $body = trim($text);
        if ($body === '') {
            return [];
        }

        $lines = preg_split('/\R+/', $body) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $line): string => (preg_match('/^[•\-]/', trim($line)) ? trim($line) : '• '.trim($line)),
            array_filter(array_map('trim', $lines)),
        )));
    }
}
