<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsOrgWing;

/**
 * Resolves the Wing / placement label shown on attendance sheets.
 */
final class HrmsAttendancePlacement
{
    public static function wingLabel(?HrmsEmployee $employee): string
    {
        if (! $employee) {
            return '';
        }

        $employee->loadMissing([
            'orgWing:id,name',
            'orgSection:id,name',
            'orgRegionalOffice:id,name',
            'orgSubOffice:id,name',
            'orgHead:id,name',
            'designation:id,name,orgWingId',
            'designation.orgWing:id,name',
            'currentPosting',
        ]);

        $direct = trim((string) ($employee->orgWing?->name ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        $postingWingId = (int) ($employee->currentPosting?->orgWingId ?? 0);
        if ($postingWingId > 0) {
            $postingWing = trim((string) (HrmsOrgWing::query()->whereKey($postingWingId)->value('name') ?? ''));
            if ($postingWing !== '') {
                return $postingWing;
            }
        }

        $designationWing = trim((string) ($employee->designation?->orgWing?->name ?? ''));
        if ($designationWing !== '') {
            return $designationWing;
        }

        if (filled($employee->currentPosting?->designationId)) {
            $fromPostingDesignation = trim((string) (
                HrmsDesignation::query()
                    ->whereKey((int) $employee->currentPosting->designationId)
                    ->with('orgWing:id,name')
                    ->first()
                    ?->orgWing
                    ?->name ?? ''
            ));
            if ($fromPostingDesignation !== '') {
                return $fromPostingDesignation;
            }
        }

        foreach ([
            $employee->orgSection?->name,
            $employee->orgRegionalOffice?->name,
            $employee->orgSubOffice?->name,
            $employee->orgHead?->name,
        ] as $label) {
            $label = trim((string) ($label ?? ''));
            if ($label !== '') {
                return $label;
            }
        }

        return '';
    }

    public static function designationLabel(?HrmsEmployee $employee, ?string $snapshotTitle = null): string
    {
        $snapshot = trim((string) ($snapshotTitle ?? ''));
        if ($snapshot !== '') {
            return $snapshot;
        }

        if (! $employee) {
            return '';
        }

        $employee->loadMissing(['designation:id,name', 'currentPosting']);

        $name = trim((string) ($employee->designation?->name ?? ''));
        if ($name !== '') {
            return $name;
        }

        if (filled($employee->currentPosting?->designationId)) {
            return trim((string) (
                HrmsDesignation::query()
                    ->whereKey((int) $employee->currentPosting->designationId)
                    ->value('name') ?? ''
            ));
        }

        return '';
    }
}
