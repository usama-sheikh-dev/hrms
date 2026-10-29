<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\RefGender;
use App\Models\User;

final class HrmsEmployeeViewData
{
    /**
     * @return list<string>
     */
    public static function relations(): array
    {
        return [
            'regularDetail.quota',
            'contractPsdp.project',
            'shortTermDetail.project',
            'designation.payScale',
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
            'educations.specializations',
            'educations.technicalQualifications',
            'houseRequisitions',
            'medicalReimbursements',
            'deathCases',
            'charges.chargeType',
            'charges.designation',
            'promotions',
            'timeScales',
            'timeScalePayScale',
            'domicileProvince',
            'domicileDistrict',
            'hrQualification',
            'postings.orgHead',
            'postings.orgRegionalOffice',
            'postings.orgSubOffice',
            'postings.orgWing',
            'postings.orgSection',
            'postings.orgSubSection1',
            'postings.orgSubSection2',
            'postings.designation',
            'postings.opsDesignation.payScale',
            'currentPosting',
            'serviceRecords',
            'familyMembers',
            'disciplinaryActions.penaltyType',
            'disciplinaryActions.penalty',
            'extensions.employeeType',
            'deputationOuts',
        ];
    }

    /**
     * Lightweight relations for View Employee header + accordion titles (no heavy collections).
     *
     * @return list<string>
     */
    public static function headerRelations(): array
    {
        return [
            'regularDetail.quota',
            'contractPsdp.project',
            'shortTermDetail.project',
            'designation.payScale',
            'timeScalePayScale',
            'employeeType',
            'orgHead',
            'orgRegionalOffice',
            'orgSubOffice',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'domicileProvince',
            'domicileDistrict',
            'hrQualification',
            'currentPosting.opsDesignation.payScale',
        ];
    }

    /**
     * Status chips for the employee record header (OPS, Time Scale, Charge, Deputation Out, Death Case).
     * Only includes items that currently apply — empty list when none.
     *
     * @return list<array{key: string, label: string, tone: string}>
     */
    public static function headerStatusChips(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'currentPosting.opsDesignation.payScale',
            'timeScalePayScale',
        ]);

        // Active charges only (avoid hydrating full charge history for the header).
        if (! $employee->relationLoaded('charges')) {
            $employee->load([
                'charges' => static function ($query): void {
                    $query->active()->with(['chargeType:id,name', 'designation:id,name']);
                },
            ]);
        } else {
            $employee->loadMissing(['charges.chargeType', 'charges.designation']);
        }

        // Open Deputation Out rows only.
        if (! $employee->relationLoaded('deputationOuts')) {
            $employee->load([
                'deputationOuts' => static function ($query): void {
                    $query->whereIn('status', ['active', 'extended'])
                        ->orderByDesc('startDate')
                        ->orderByDesc('id');
                },
            ]);
        }

        $chips = [];

        $posting = $employee->currentPosting;
        if ($posting && (bool) $posting->opsEnabled) {
            $opsDesignation = $posting->opsDesignation;
            $opsDetail = '';
            if ($opsDesignation) {
                $opsDetail = trim(
                    (string) $opsDesignation->name
                    .(filled($opsDesignation->payScaleLabel()) ? ' — '.$opsDesignation->payScaleLabel() : '')
                );
            }
            $chips[] = [
                'key' => 'ops',
                'label' => $opsDetail !== ''
                    ? __('OPS').': '.$opsDetail
                    : __('Own Pay Scale'),
                'tone' => 'accent',
            ];
        }

        $timeScaleName = trim((string) ($employee->timeScalePayScale?->name ?? ''));
        if (filled($employee->timeScalePayScaleId) && $timeScaleName !== '') {
            $chips[] = [
                'key' => 'time_scale',
                'label' => __('Time Scale').': '.$timeScaleName,
                'tone' => 'accent',
            ];
        }

        $activeCharges = $employee->charges
            ->filter(static fn ($charge): bool => method_exists($charge, 'isCurrentlyActive') && $charge->isCurrentlyActive())
            ->values();

        foreach ($activeCharges as $charge) {
            $typeName = trim((string) ($charge->chargeType?->name ?? ''));
            $desigName = trim((string) ($charge->designation?->name ?? ''));
            if ($typeName !== '' && $desigName !== '') {
                $label = __('Charge').': '.$typeName.' — '.$desigName;
            } elseif ($typeName !== '') {
                $label = __('Charge').': '.$typeName;
            } elseif ($desigName !== '') {
                $label = __('Charge').': '.$desigName;
            } else {
                $label = __('Charge');
            }

            $chips[] = [
                'key' => 'charge-'.$charge->getKey(),
                'label' => $label,
                'tone' => 'default',
            ];
        }

        $activeDeputation = $employee->deputationOuts->first(
            static fn ($row): bool => in_array((string) ($row->status ?? ''), ['active', 'extended'], true)
        );
        if ($activeDeputation) {
            $dept = trim((string) ($activeDeputation->borrowingDepartment ?? ''));
            $chips[] = [
                'key' => 'deputation_out',
                'label' => $dept !== ''
                    ? __('Deputation Out').': '.$dept
                    : __('Deputation Out'),
                'tone' => 'default',
            ];
        }

        $deathCount = $employee->death_cases_count ?? null;
        if ($deathCount === null) {
            $deathCount = $employee->relationLoaded('deathCases')
                ? $employee->deathCases->count()
                : $employee->deathCases()->count();
        }
        if ((int) $deathCount > 0) {
            $chips[] = [
                'key' => 'death_case',
                'label' => __('Death Case'),
                'tone' => 'danger',
            ];
        }

        return $chips;
    }

    /**
     * Relations required when a View Employee accordion section is first opened.
     *
     * @return list<string>
     */
    public static function sectionRelations(string $sectionKey): array
    {
        return match ($sectionKey) {
            'personal' => [
                'domicileProvince',
                'domicileDistrict',
                // Family Tree is nested under Personal information on View.
                'familyMembers',
            ],
            'family_tree' => [
                'familyMembers',
            ],
            'employment' => [
                'regularDetail.quota',
                'contractPsdp.project',
                'shortTermDetail.project',
                'designation.payScale',
                'employeeType',
                'deputationOuts',
                'orgWing',
            ],
            'hierarchy' => [
                'orgHead',
                'orgRegionalOffice',
                'orgSubOffice',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
                'currentPosting',
                'designation.payScale',
            ],
            'posting' => [
                'postings.orgHead',
                'postings.orgRegionalOffice',
                'postings.orgSubOffice',
                'postings.orgWing',
                'postings.orgSection',
                'postings.orgSubSection1',
                'postings.orgSubSection2',
                'postings.designation',
                'postings.opsDesignation.payScale',
                'currentPosting',
            ],
            'service_records' => [
                'serviceRecords',
            ],
            'extension' => [
                'extensions.employeeType',
            ],
            'death_case' => [
                'deathCases',
            ],
            'disciplinary' => [
                'disciplinaryActions.penaltyType',
                'disciplinaryActions.penalty',
            ],
            'deputation' => [
                'deputationOuts',
            ],
            'education' => [
                'educations.qualification',
                'educations.specializations',
                'educations.technicalQualifications',
                'hrQualification',
            ],
            'training' => [
                'trainings',
            ],
            'documents' => [
                'documents',
            ],
            'house_requisition' => [
                'houseRequisitions',
            ],
            'medical_reimbursement' => [
                'medicalReimbursements',
            ],
            'charges' => [
                'charges.chargeType',
                'charges.designation',
            ],
            'promotion' => [
                'promotions',
            ],
            'time_scale' => [
                'timeScales',
                'timeScalePayScale',
                'designation.payScale',
            ],
            default => [],
        };
    }

    /**
     * Apply withCount attributes used by View accordion headers (avoids hydrating collections).
     */
    public static function applyHeaderCounts(HrmsEmployee $employee): void
    {
        $employee->loadCount([
            'familyMembers',
            'postings',
            'serviceRecords',
            'deathCases',
            'charges',
            'promotions',
            'timeScales',
            'disciplinaryActions',
            'deputationOuts',
            'educations',
            'trainings',
            'documents',
            'houseRequisitions',
            'medicalReimbursements',
            'extensions as extension_appointment_periods_count' => static function ($query): void {
                $query->where(function ($q): void {
                    $q->whereNotNull('extensionFrom')
                        ->orWhereNotNull('extensionTo');
                });
            },
        ]);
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
     * Heading name with gender honorific for profile PDF (Mr. / Ms.).
     */
    public static function titledHeadingName(HrmsEmployee $employee): string
    {
        $name = self::headingName($employee);
        if ($name === '' || $name === __('N/A')) {
            return $name;
        }

        $bare = trim((string) preg_replace('/^(Mr|Mrs|Ms|Miss|Dr)\.?\s+/iu', '', $name));
        if ($bare === '') {
            $bare = $name;
        }

        $honorific = RefGender::honorificFor($employee->gender);
        if ($honorific === null) {
            return $bare;
        }

        return $honorific.' '.$bare;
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
     * Org-tier IDs for display: employee → current posting → designation, then parent enrichment.
     *
     * @return array{
     *     orgHeadId: ?int,
     *     orgRegionalOfficeId: ?int,
     *     orgSubOfficeId: ?int,
     *     orgWingId: ?int,
     *     directorId: ?int,
     *     deputyDirectorId: ?int,
     *     assistantDirectorId: ?int
     * }
     */
    public static function resolvedPlacementIds(HrmsEmployee $employee): array
    {
        $employee->loadMissing([
            'currentPosting',
            'designation',
            'postings',
        ]);

        $posting = $employee->currentPosting
            ?? ($employee->relationLoaded('postings')
                ? $employee->postings->firstWhere('isCurrent', true)
                : null);

        $designation = $employee->designation;

        $pick = static function (string $field) use ($employee, $posting, $designation): ?int {
            foreach ([$employee->{$field} ?? null, $posting?->{$field} ?? null, $designation?->{$field} ?? null] as $raw) {
                if (filled($raw) && (int) $raw > 0) {
                    return (int) $raw;
                }
            }

            return null;
        };

        $placement = [
            'orgHeadId' => $pick('orgHeadId'),
            'orgRegionalOfficeId' => $pick('orgRegionalOfficeId'),
            'orgSubOfficeId' => $pick('orgSubOfficeId'),
            'orgWingId' => $pick('orgWingId'),
            'directorId' => $pick('directorId'),
            'deputyDirectorId' => $pick('deputyDirectorId'),
            'assistantDirectorId' => $pick('assistantDirectorId'),
        ];

        $placement = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($placement);

        return [
            'orgHeadId' => isset($placement['orgHeadId']) && filled($placement['orgHeadId']) ? (int) $placement['orgHeadId'] : null,
            'orgRegionalOfficeId' => isset($placement['orgRegionalOfficeId']) && filled($placement['orgRegionalOfficeId']) ? (int) $placement['orgRegionalOfficeId'] : null,
            'orgSubOfficeId' => isset($placement['orgSubOfficeId']) && filled($placement['orgSubOfficeId']) ? (int) $placement['orgSubOfficeId'] : null,
            'orgWingId' => isset($placement['orgWingId']) && filled($placement['orgWingId']) ? (int) $placement['orgWingId'] : null,
            'directorId' => isset($placement['directorId']) && filled($placement['directorId']) ? (int) $placement['directorId'] : null,
            'deputyDirectorId' => isset($placement['deputyDirectorId']) && filled($placement['deputyDirectorId']) ? (int) $placement['deputyDirectorId'] : null,
            'assistantDirectorId' => isset($placement['assistantDirectorId']) && filled($placement['assistantDirectorId']) ? (int) $placement['assistantDirectorId'] : null,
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

        $ids = self::resolvedPlacementIds($employee);
        $labels = self::placementFieldLabels();
        $relationByLevel = [
            HrmsOrganogram::LEVEL_HEAD => $employee->orgHead,
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => $employee->orgRegionalOffice,
            HrmsOrganogram::LEVEL_SUB_OFFICE => $employee->orgSubOffice,
            HrmsOrganogram::LEVEL_WING => $employee->orgWing,
            HrmsOrganogram::LEVEL_SECTION => $employee->orgSection,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $employee->orgSubSection1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $employee->orgSubSection2,
        ];
        $steps = [];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            $id = $field ? ($ids[$field] ?? null) : null;
            $name = null;

            if ($id) {
                $name = HrmsOrganogramTierBridge::tierNameForLevel($level, $id);
            }

            if (! filled($name)) {
                $unit = $relationByLevel[$level] ?? null;
                if ($unit && filled($unit->name ?? null)) {
                    $raw = (string) $unit->name;
                    $name = match ($level) {
                        HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOfficeScope::formatOfficeBranchLabel($raw, 'RO'),
                        HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOfficeScope::formatOfficeBranchLabel($raw, 'SO'),
                        default => $raw,
                    };
                }
            }

            if (! filled($name)) {
                continue;
            }

            $steps[] = [
                'label' => $labels[$level] ?? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? ucfirst($level)),
                'name' => (string) $name,
                'level' => $level,
            ];
        }

        return $steps;
    }

    /**
     * Wing / department label for employee detail surfaces.
     * Only returns a real wing name — never Head / section fallbacks.
     */
    public static function wingLabel(HrmsEmployee $employee): ?string
    {
        $ids = self::resolvedPlacementIds($employee);
        if (filled($ids['orgWingId'] ?? null)) {
            $name = HrmsOrganogramTierBridge::tierNameForLevel(
                HrmsOrganogram::LEVEL_WING,
                (int) $ids['orgWingId'],
            );
            if (filled($name)) {
                return (string) $name;
            }
        }

        $employee->loadMissing([
            'orgWing',
            'currentPosting',
        ]);

        $direct = trim((string) ($employee->orgWing?->name ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        $postingWingId = (int) ($employee->currentPosting?->orgWingId ?? 0);
        if ($postingWingId > 0) {
            $postingWing = trim((string) (
                HrmsOrganogramTierBridge::tierNameForLevel(HrmsOrganogram::LEVEL_WING, $postingWingId) ?? ''
            ));
            if ($postingWing !== '') {
                return $postingWing;
            }
        }

        return null;
    }

    /**
     * Units above the employee's own organogram seat (full reporting chain).
     * Example for AD: Head › Wing › Director › Deputy Director.
     * Example for Director: Head › Wing.
     *
     * @return list<array{label: string, name: string, level: string}>
     */
    public static function upperHierarchySteps(HrmsEmployee $employee): array
    {
        $steps = self::placementSteps($employee);
        if ($steps === []) {
            return [];
        }

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($employee->roleLevelCode);
        $upper = [];

        foreach ($steps as $step) {
            $level = $step['level'] ?? null;

            if (filled($targetLevel) && $level === $targetLevel) {
                break;
            }

            $upper[] = $step;
        }

        if (! filled($targetLevel) && $upper !== []) {
            // No seat mapping — drop the employee's deepest stored tier (own seat).
            array_pop($upper);
        }

        return array_values($upper);
    }

    public static function upperHierarchyPath(HrmsEmployee $employee): ?string
    {
        $parts = array_values(array_filter(
            array_map(
                static fn (array $step): string => trim((string) ($step['name'] ?? '')),
                self::upperHierarchySteps($employee),
            ),
            static fn (string $name): bool => $name !== '',
        ));

        return $parts !== [] ? implode(' › ', $parts) : null;
    }

    public static function placementPath(HrmsEmployee $employee): string
    {
        $ids = self::resolvedPlacementIds($employee);

        $path = HrmsEmployeeOrgPlacement::formatPlacementPath(
            $ids['orgHeadId'],
            $ids['orgRegionalOfficeId'],
            $ids['orgSubOfficeId'],
            $ids['orgWingId'],
            $ids['directorId'],
            $ids['deputyDirectorId'],
            $ids['assistantDirectorId'],
        );

        if ($path !== '') {
            return $path;
        }

        $steps = self::placementSteps($employee);

        return collect($steps)->pluck('name')->filter()->implode(' › ');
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
