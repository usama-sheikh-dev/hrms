<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeTransfer;

final class HrmsEmployeeTransferPlacement
{
    /** @var list<string> */
    public const OFFICE_SCOPE_FIELDS = ['fromOfficeScope', 'toOfficeScope'];

    /**
     * @return list<string>
     */
    public static function orgFieldsForSide(string $side): array
    {
        return array_map(
            static fn (string $field): string => self::field($side, $field),
            array_values(HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL),
        );
    }

    /**
     * Map employee org FK field → transfer table column suffix.
     * Transfer table still uses fromOrgSectionId / toOrgSubSection1Id / … naming.
     *
     * @var array<string, string>
     */
    private const EMPLOYEE_FIELD_TO_TRANSFER_SUFFIX = [
        'directorId' => 'OrgSectionId',
        'deputyDirectorId' => 'OrgSubSection1Id',
        'assistantDirectorId' => 'OrgSubSection2Id',
    ];

    public static function field(string $side, string $employeeOrgField): string
    {
        $suffix = self::EMPLOYEE_FIELD_TO_TRANSFER_SUFFIX[$employeeOrgField]
            ?? ucfirst($employeeOrgField);

        return $side.$suffix;
    }

    public static function fieldForLevel(string $side, string $level): string
    {
        $employeeField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        if ($employeeField === null) {
            return '';
        }

        return self::field($side, $employeeField);
    }

    public static function designationField(string $side): string
    {
        return $side.'DesignationId';
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyFormState(): array
    {
        $state = [
            'fromOfficeScope' => HrmsOfficeScope::HEAD_OFFICE,
            'toOfficeScope' => HrmsOfficeScope::HEAD_OFFICE,
            'fromDesignationId' => '',
            'toDesignationId' => '',
            'orderNumber' => '',
            'orderDate' => '',
            'effectiveDate' => '',
            'reason' => '',
            'status' => 'pending',
            'remarks' => '',
        ];

        foreach (['from', 'to'] as $side) {
            foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
                $state[self::field($side, $field)] = '';
            }
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    public static function formStateFromEmployee(HrmsEmployee $employee): array
    {
        $employee->loadMissing(['currentPosting', 'designation', 'postings']);
        $current = $employee->currentPosting
            ?? ($employee->relationLoaded('postings')
                ? $employee->postings->firstWhere('isCurrent', true)
                : null);
        $state = self::emptyFormState();

        $ids = HrmsEmployeeViewData::resolvedPlacementIds($employee);

        foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
            $value = $ids[$field] ?? null;
            $state[self::field('from', $field)] = filled($value) ? (string) $value : '';
        }

        $designationId = $current?->designationId ?: $employee->designationId;
        $state['fromDesignationId'] = filled($designationId) ? (string) $designationId : '';
        $state['fromOfficeScope'] = filled($current?->officeScope)
            ? (string) $current->officeScope
            : self::inferOfficeScopeFromResolvedIds($ids, $employee, $current);
        $state['orderDate'] = now()->format('Y-m-d');

        if (! filled($state['fromOrgHeadId'] ?? null)) {
            $headId = $ids['orgHeadId']
                ?? $current?->orgHeadId
                ?? $employee->orgHeadId
                ?? HrmsOrganogram::headUnitId();
            $state['fromOrgHeadId'] = filled($headId) ? (string) $headId : '';
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function persistedAttributes(array $form): array
    {
        $attributes = [
            'fromOfficeScope' => (string) ($form['fromOfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE),
            'toOfficeScope' => (string) ($form['toOfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE),
            'fromDesignationId' => self::nullableInt($form['fromDesignationId'] ?? null),
            'toDesignationId' => self::nullableInt($form['toDesignationId'] ?? null),
            'orderNumber' => filled($form['orderNumber'] ?? null) ? (string) $form['orderNumber'] : null,
            'orderDate' => filled($form['orderDate'] ?? null) ? (string) $form['orderDate'] : null,
            'effectiveDate' => filled($form['effectiveDate'] ?? null) ? (string) $form['effectiveDate'] : null,
            'reason' => filled($form['reason'] ?? null) ? (string) $form['reason'] : null,
            'status' => (string) ($form['status'] ?? 'pending'),
            'remarks' => filled($form['remarks'] ?? null) ? (string) $form['remarks'] : null,
        ];

        foreach (['from', 'to'] as $side) {
            foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
                $key = self::field($side, $field);
                $attributes[$key] = self::nullableInt($form[$key] ?? null);
            }
        }

        return $attributes;
    }

    public static function hasDestinationPlacement(array $form): bool
    {
        foreach (self::orgFieldsForSide('to') as $field) {
            if (filled($form[$field] ?? null)) {
                return true;
            }
        }

        return filled($form['toDesignationId'] ?? null);
    }

    public static function placementsMatch(array $form): bool
    {
        $from = self::placementFingerprint($form, 'from');
        $to = self::placementFingerprint($form, 'to');

        return $from !== [] && $from === $to;
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, int|string>
     */
    public static function placementFingerprint(array $form, string $side): array
    {
        $fingerprint = [];

        foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
            $key = self::field($side, $field);
            if (filled($form[$key] ?? null)) {
                $fingerprint[$key] = (int) $form[$key];
            }
        }

        if (filled($form[self::designationField($side)] ?? null)) {
            $fingerprint[self::designationField($side)] = (int) $form[self::designationField($side)];
        }

        ksort($fingerprint);

        return $fingerprint;
    }

    public static function placementSummary(HrmsEmployeeTransfer $transfer, string $side): string
    {
        $parts = [];

        foreach (self::placementLabeledParts($transfer, $side) as $part) {
            $parts[] = $part['value'];
        }

        return $parts === [] ? '—' : implode(' / ', $parts);
    }

    /**
     * Labeled placement rows for emails (only levels that are set).
     *
     * @return list<array{label: string, value: string}>
     */
    public static function placementEmailRows(HrmsEmployeeTransfer $transfer, string $side, string $prefix): array
    {
        $rows = [];

        foreach (self::placementLabeledParts($transfer, $side) as $part) {
            $rows[] = [
                'label' => trim($prefix.' '.$part['label']),
                'value' => $part['value'],
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public static function placementLabeledParts(HrmsEmployeeTransfer $transfer, string $side): array
    {
        $parts = [];

        $levelLabels = [
            HrmsOrganogram::LEVEL_HEAD => HrmsOrganogram::LEVEL_CREATE_BUTTON_LABELS[HrmsOrganogram::LEVEL_HEAD],
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE],
            HrmsOrganogram::LEVEL_WING => HrmsOrganogram::LEVEL_CREATE_BUTTON_LABELS[HrmsOrganogram::LEVEL_WING],
            HrmsOrganogram::LEVEL_SECTION => 'Director',
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1],
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2],
        ];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $field = self::fieldForLevel($side, $level);
            $id = $transfer->{$field} ?? null;
            if (! filled($id)) {
                continue;
            }

            $label = self::resolveUnitLabel($level, (int) $id, $transfer, $side);
            if ($label === null) {
                continue;
            }

            $parts[] = [
                'label' => $levelLabels[$level] ?? HrmsOrganogram::createButtonLabel($level),
                'value' => $label,
            ];
        }

        $designationField = self::designationField($side);
        $designationId = $transfer->{$designationField} ?? null;
        if (filled($designationId)) {
            $designation = $transfer->relationLoaded($side.'Designation')
                ? $transfer->{$side.'Designation'}
                : HrmsDesignation::query()->find((int) $designationId);

            if ($designation) {
                $parts[] = [
                    'label' => 'Designation',
                    'value' => (string) $designation->name,
                ];
            }
        }

        return $parts;
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<int, string>
     */
    public static function orgOptionsForSide(array $form, string $side, string $level): array
    {
        $officeScope = (string) ($form[$side.'OfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
        $parentLevel = HrmsOrganogram::parentLevelFor($level);
        $parentId = null;

        if ($level === HrmsOrganogram::LEVEL_WING) {
            $parentId = self::wingParentIdForSide($form, $side);
        } elseif (
            $level === HrmsOrganogram::LEVEL_SUB_OFFICE
            && $officeScope === HrmsOfficeScope::SUB_OFFICE
        ) {
            $parentId = null;
        } elseif ($parentLevel !== null) {
            $parentField = self::fieldForLevel($side, $parentLevel);
            $parentId = filled($form[$parentField] ?? null) ? (int) $form[$parentField] : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel($level, $parentId, null, $officeScope);

        $selectedField = self::fieldForLevel($side, $level);
        $selectedId = filled($form[$selectedField] ?? null) ? (int) $form[$selectedField] : null;
        if (
            $selectedId
            && ! array_key_exists($selectedId, $options)
            && ! array_key_exists((string) $selectedId, $options)
        ) {
            $label = self::unitNameForLevel($level, $selectedId);
            if ($label !== null) {
                $options[$selectedId] = $label;
            }
        }

        return $options;
    }

    public static function wingParentIdForSide(array $form, string $side): ?int
    {
        $scope = (string) ($form[$side.'OfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);

        return match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => filled($form[self::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)] ?? null)
                ? (int) $form[self::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)]
                : null,
            HrmsOfficeScope::SUB_OFFICE => filled($form[self::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE)] ?? null)
                ? (int) $form[self::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE)]
                : null,
            default => HrmsOrganogram::headUnitId(),
        };
    }

    /**
     * @param  array<string, mixed>  $form
     */
    public static function clearDescendants(array &$form, string $side, string $level): void
    {
        $clear = false;

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $orderedLevel) {
            if ($orderedLevel === $level) {
                $clear = true;

                continue;
            }

            if (! $clear) {
                continue;
            }

            $form[self::fieldForLevel($side, $orderedLevel)] = '';
        }
    }

    /**
     * @param  array{
     *     orgHeadId: ?int,
     *     orgRegionalOfficeId: ?int,
     *     orgSubOfficeId: ?int,
     *     orgWingId: ?int,
     *     directorId: ?int,
     *     deputyDirectorId: ?int,
     *     assistantDirectorId: ?int
     * }  $ids
     */
    private static function inferOfficeScopeFromResolvedIds(
        array $ids,
        HrmsEmployee $employee,
        ?HrmsEmployeePosting $current = null,
    ): string {
        if (filled($ids['orgSubOfficeId'] ?? null)
            || filled($current?->orgSubOfficeId)
            || filled($employee->orgSubOfficeId)) {
            return HrmsOfficeScope::SUB_OFFICE;
        }

        if (filled($ids['orgRegionalOfficeId'] ?? null)
            || filled($current?->orgRegionalOfficeId)
            || filled($employee->orgRegionalOfficeId)) {
            return HrmsOfficeScope::REGIONAL_OFFICE;
        }

        return HrmsOfficeScope::HEAD_OFFICE;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return filled($value) ? (int) $value : null;
    }

    private static function unitNameForLevel(string $level, int $id): ?string
    {
        if ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $name = \App\Models\HrmsOrgRegionalOffice::query()->whereKey($id)->value('name');

            return filled($name)
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $name, 'RO')
                : null;
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $so = \App\Models\HrmsOrgSubOffice::query()
                ->with(['regionalOffice:id,name'])
                ->whereKey($id)
                ->first(['id', 'name', 'regionalOfficeId']);
            if (! $so) {
                return null;
            }

            $roName = (string) ($so->regionalOffice?->name ?? '');

            return $roName !== ''
                ? HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($roName, (string) $so->name)
                : HrmsOfficeScope::formatOfficeBranchLabel((string) $so->name, 'SO');
        }

        $unit = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => \App\Models\HrmsOrgHead::query()->with('department:id,name')->find($id),
            HrmsOrganogram::LEVEL_WING => \App\Models\HrmsOrgWing::query()->with('department:id,name')->find($id),
            HrmsOrganogram::LEVEL_SECTION => \App\Models\HrmsOrgDirector::query()->with('department:id,name')->find($id),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => \App\Models\HrmsOrgDeputyDirector::query()->find($id),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => \App\Models\HrmsOrgAssistantDirector::query()->find($id),
            default => null,
        };

        if (! $unit) {
            return null;
        }

        return (string) $unit->name;
    }

    private static function resolveUnitLabel(
        string $level,
        int $id,
        HrmsEmployeeTransfer $transfer,
        string $side,
    ): ?string {
        $relation = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => $side.'OrgHead',
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => $side.'OrgRegionalOffice',
            HrmsOrganogram::LEVEL_SUB_OFFICE => $side.'OrgSubOffice',
            HrmsOrganogram::LEVEL_WING => $side.'OrgWing',
            HrmsOrganogram::LEVEL_SECTION => $side.'OrgSection',
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $side.'OrgSubSection1',
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $side.'OrgSubSection2',
            default => null,
        };

        if ($relation !== null) {
            $unit = $transfer->relationLoaded($relation)
                ? $transfer->{$relation}
                : $transfer->{$relation}()->first();

            if ($unit) {
                return (string) $unit->name;
            }
        }

        return null;
    }
}
