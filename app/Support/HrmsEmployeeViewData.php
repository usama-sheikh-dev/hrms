<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeTransfer;
use App\Models\User;

final class HrmsEmployeeViewData
{
    /**
     * @return list<string>
     */
    public static function relations(): array
    {
        return [
            'project',
            'designation',
            'employeeType',
            'orgHead',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'documents',
            'trainings',
            'educations.qualification',
            'houseRequisitions',
            'medicalReimbursements',
            'deathCases',
            'domicileProvince',
            'domicileDistrict',
            'hrQualification',
            'quota',
            'postings',
            'serviceRecords',
            'familyMembers',
            'disciplinaryActions',
            ...array_map(
                static fn (string $relation): string => 'transfers.'.$relation,
                HrmsEmployeeTransfer::relationNames(),
            ),
            'appointmentPeriods.employeeType',
            'deputations.deputationAgainstDesignation',
        ];
    }

    public static function forLoginUser(int $loginId): ?HrmsEmployee
    {
        return HrmsEmployee::query()
            ->with(self::relations())
            ->where('uid', $loginId)
            ->where('isActive', true)
            ->first();
    }

    public static function roleLabel(HrmsEmployee $employee, bool $includeOrderPrefix = true, bool $includeBps = true): string
    {
        if (! filled($employee->roleLevelCode)) {
            return '—';
        }

        return HrmsNavttcRoleLevels::label($employee->roleLevelCode, $includeOrderPrefix, $includeBps);
    }

    /**
     * Employee name for page headings — strips trailing parenthetical tags and role-code suffixes from demo names.
     */
    public static function headingName(HrmsEmployee $employee): string
    {
        $name = trim($employee->full_name);
        if ($name === '') {
            return '—';
        }

        $name = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $name));

        if (filled($employee->employeeCode)) {
            $segments = array_values(array_filter(explode('-', strtoupper(trim($employee->employeeCode)))));

            if (count($segments) >= 2 && $segments[0] === 'DEMO') {
                array_shift($segments);
                $trailing = array_pop($segments);

                if ($trailing !== null && strlen($trailing) === 1) {
                    foreach (array_reverse($segments) as $roleCode) {
                        if (strlen($roleCode) < 2) {
                            continue;
                        }

                        $pattern = '/\s'.preg_quote($roleCode, '/').'\s*$/i';

                        if (preg_match($pattern, $name)) {
                            $name = trim((string) preg_replace($pattern, '', $name));
                            break;
                        }
                    }
                }
            }
        }

        return $name !== '' ? $name : '—';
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

    /**
     * @return array{duration: ?string, dateOfRetirement: ?string, helperText: ?string}
     */
    public static function employeeTypeTerms(HrmsEmployee $employee): array
    {
        return HrmsEmployeeTypeTerms::resolveForEmployee($employee);
    }
}
