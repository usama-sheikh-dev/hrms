<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsJobPosting
{
    /** @var list<string> */
    public const EMPLOYMENT_TYPES = [
        'Regular',
        'Contract',
        'Deputation',
        'Contingent',
        'Project-based',
        'Internship',
    ];

    /** @var list<string> */
    public const EXPERIENCE_LEVELS = [
        'Entry level',
        'Mid level',
        'Senior',
        'Executive',
    ];

    /**
     * @return list<array{key: string, label: string, hint: string, field: string}>
     */
    public static function publishChannelOptions(): array
    {
        return [
            [
                'key' => 'jobPortal',
                'field' => 'publishChannelJobPortal',
                'label' => 'Job portal',
                'hint' => 'Publish on the public careers job portal.',
            ],
            [
                'key' => 'navttc',
                'field' => 'publishChannelNavttc',
                'label' => 'NAVTTC Job Portal',
                'hint' => 'Send the job announcement by email to the NAVTTC careers list.',
            ],
            [
                'key' => 'media',
                'field' => 'publishChannelMedia',
                'label' => 'Media',
                'hint' => 'Send the announcement template by email to press and media contacts.',
            ],
        ];
    }

    public static function hasActivePublishChannel(array $data): bool
    {
        return ! empty($data['publishChannelJobPortal'])
            || ! empty($data['publishChannelNavttc'])
            || ! empty($data['publishChannelMedia']);
    }

    public static function formatPublishChannelsSummary(object $job): string
    {
        $parts = [];
        if ($job->publishChannelJobPortal ?? false) {
            $parts[] = 'Job portal';
        }
        if ($job->publishChannelNavttc ?? false) {
            $parts[] = 'NAVTTC Job Portal';
        }
        if ($job->publishChannelMedia ?? false) {
            $parts[] = 'Media';
        }

        return $parts !== [] ? implode('; ', $parts) : 'Not published';
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => 'Published',
            'draft' => 'Draft',
            default => 'Draft',
        };
    }

    public static function statusBadgeClass(string $status): string
    {
        return $status === 'open'
            ? 'bg-primary/10 text-primary'
            : 'bg-secondary/10 text-secondary';
    }
}
