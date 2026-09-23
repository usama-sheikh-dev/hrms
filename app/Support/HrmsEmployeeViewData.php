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
            'orgRegionalOffice',
            'orgSubOffice',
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
            'postings.orgHead',
            'postings.orgRegionalOffice',
            'postings.orgSubOffice',
            'postings.orgWing',
            'postings.orgSection',
            'postings.orgSubSection1',
            'postings.orgSubSection2',
            'postings.designation',
            'currentPosting',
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
            return __('N/A');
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
            return __('N/A');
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

        return $name !== '' ? $name : __('N/A');
    }

    /**
     * Labels aligned with Posting action form fields.
     *
     * @return array<string, string>
     */
    public static function placementFieldLabels(): array
    {
        return [
            HrmsOrganogram::LEVEL_HEAD => __('Head'),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]),
            HrmsOrganogram::LEVEL_SUB_OFFICE => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]),
            HrmsOrganogram::LEVEL_WING => __('Wing'),
            HrmsOrganogram::LEVEL_SECTION => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => __('Deputy Director'),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => __('Assistant Director'),
        ];
    }

    /**
     * @return list<array{label: string, name: string, level: string}>
     */
    public static function placementSteps(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'orgHead',
            'orgRegionalOffice',
            'orgSubOffice',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
        ]);

        $units = [
            HrmsOrganogram::LEVEL_HEAD => $employee->orgHead,
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => $employee->orgRegionalOffice,
            HrmsOrganogram::LEVEL_SUB_OFFICE => $employee->orgSubOffice,
            HrmsOrganogram::LEVEL_WING => $employee->orgWing,
            HrmsOrganogram::LEVEL_SECTION => $employee->orgSection,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $employee->orgSubSection1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $employee->orgSubSection2,
        ];

        $labels = self::placementFieldLabels();
        $steps = [];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $unit = $units[$level] ?? null;
            if (! $unit || ! filled($unit->name ?? null)) {
                continue;
            }

            $name = (string) $unit->name;
            if (filled($unit->code ?? null)) {
                $name .= ' · '.$unit->code;
            }

            $steps[] = [
                'label' => $labels[$level] ?? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? ucfirst($level)),
                'name' => $name,
                'level' => $level,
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
