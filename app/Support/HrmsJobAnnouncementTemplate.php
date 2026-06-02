<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsJob;
use Illuminate\Support\Carbon;

final class HrmsJobAnnouncementTemplate
{
    public static function build(HrmsJob $job): string
    {
        $job->loadMissing('department');

        $lines = [
            'NAVTTC — JOB ANNOUNCEMENT',
            str_repeat('═', 40),
            '',
            'Post: '.$job->title,
            'Reference: '.($job->jobCode ?? '—'),
            'Centre / wing: '.($job->department?->name ?? '—'),
            'BPS scale: '.($job->bps ?? '—'),
            'Vacancies: '.$job->positionsCount,
            'Location: '.($job->location ?: 'As per NAVTTC policy'),
            'Mode of appointment: '.($job->employmentType ?? '—'),
            'Experience: '.($job->experienceLevel ?? '—').(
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

        foreach ([
            'KEY RESPONSIBILITIES' => $job->responsibilities,
            'REQUIREMENTS' => $job->requirements,
            'QUALIFICATIONS' => $job->qualifications,
            'PREFERRED SKILLS' => $job->preferredSkills,
            'BENEFITS' => $job->benefits,
        ] as $label => $text) {
            $block = self::bulletBlock($label, (string) ($text ?? ''));
            if ($block !== '') {
                $lines[] = $block;
            }
        }

        $email = trim((string) ($job->applicationEmail ?? ''));
        $lines[] = 'HOW TO APPLY';
        $lines[] = $email !== ''
            ? 'Send your application with CV and required documents to: '.$email
            : 'Contact HR for application instructions.';
        if (filled($job->applicationInstructions)) {
            $lines[] = '';
            $lines[] = trim((string) $job->applicationInstructions);
        }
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

    private static function bulletBlock(string $label, string $text): string
    {
        $body = trim($text);
        if ($body === '') {
            return '';
        }
        $lines = preg_split('/\R+/', $body) ?: [];
        $bullets = array_map(
            fn (string $l): string => (preg_match('/^[•\-]/', trim($l)) ? trim($l) : '• '.trim($l)),
            array_filter(array_map('trim', $lines)),
        );

        return $label."\n".implode("\n", $bullets)."\n";
    }
}
