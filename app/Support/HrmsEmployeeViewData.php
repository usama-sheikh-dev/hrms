<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\User;

final class HrmsEmployeeViewData
{
    /**
     * @return list<string>
     */
    public static function relations(): array
    {
        return [
            'department',
            'designation',
            'employeeType',
            'orgHead',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'manager',
            'project',
            'documents',
            'domicileProvince',
            'hrQualification',
        ];
    }

    public static function forLoginUser(int $loginId): ?HrmsEmployee
    {
        return HrmsEmployee::query()
            ->with(self::relations())
            ->where('userId', $loginId)
            ->where('isActive', true)
            ->first();
    }

    public static function roleLabel(HrmsEmployee $employee): string
    {
        return filled($employee->roleLevelCode)
            ? HrmsNavttcRoleLevels::label($employee->roleLevelCode)
            : '—';
    }

    /**
     * @return list<array{label: string, name: string}>
     */
    public static function placementSteps(HrmsEmployee $employee): array
    {
        $steps = [];
        $levels = [
            HrmsOrganogram::LEVEL_HEAD => $employee->orgHead,
            HrmsOrganogram::LEVEL_WING => $employee->orgWing,
            HrmsOrganogram::LEVEL_SECTION => $employee->orgSection,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $employee->orgSubSection1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $employee->orgSubSection2,
        ];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $unit = $levels[$level] ?? null;
            if (! $unit) {
                continue;
            }

            $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? ucfirst($level);
            if ($level === HrmsOrganogram::LEVEL_SECTION) {
                $label = __('Director (section)');
            }

            $name = $unit->name;
            if (filled($unit->code ?? null)) {
                $name .= ' · '.$unit->code;
            }

            $steps[] = [
                'label' => $label,
                'name' => $name,
            ];
        }

        return $steps;
    }

    public static function canOpenAdminEmployeeView(?User $user): bool
    {
        return $user !== null
            && Hrms::can($user)
            && ! Hrms::isEssOnlyUser($user);
    }
}
