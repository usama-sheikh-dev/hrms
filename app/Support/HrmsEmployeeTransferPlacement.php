<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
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

    public static function field(string $side, string $employeeOrgField): string
    {
        return $side.ucfirst($employeeOrgField);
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
        $state = self::emptyFormState();

        foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
            $value = $employee->{$field};
            $state[self::field('from', $field)] = filled($value) ? (string) $value : '';
        }

        $state['fromDesignationId'] = filled($employee->designationId)
            ? (string) $employee->designationId
            : '';
        $state['fromOfficeScope'] = self::inferOfficeScope($employee);
        $state['orderDate'] = now()->format('Y-m-d');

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

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            $field = self::fieldForLevel($side, $level);
            $id = $transfer->{$field} ?? null;
            if (! filled($id)) {
                continue;
            }

            $label = self::resolveUnitLabel($level, (int) $id, $transfer, $side);
            if ($label !== null) {
                $parts[] = $label;
            }
        }

        $designationField = self::designationField($side);
        $designationId = $transfer->{$designationField} ?? null;
        if (filled($designationId)) {
            $designation = $transfer->relationLoaded($side.'Designation')
                ? $transfer->{$side.'Designation'}
                : HrmsDesignation::query()->find((int) $designationId);

            if ($designation) {
                $parts[] = $designation->name;
            }
        }

        return $parts === [] ? '—' : implode(' / ', $parts);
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
        } elseif ($parentLevel !== null) {
            $parentField = self::fieldForLevel($side, $parentLevel);
            $parentId = filled($form[$parentField] ?? null) ? (int) $form[$parentField] : null;
        } elseif ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = HrmsOrganogram::headUnitId();
        }

        return HrmsEmployeeOrgPlacement::optionsForLevel($level, $parentId, null, $officeScope);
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

    private static function inferOfficeScope(HrmsEmployee $employee): string
    {
        if (filled($employee->orgSubOfficeId)) {
            return HrmsOfficeScope::SUB_OFFICE;
        }

        if (filled($employee->orgRegionalOfficeId)) {
            return HrmsOfficeScope::REGIONAL_OFFICE;
        }

        return HrmsOfficeScope::HEAD_OFFICE;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return filled($value) ? (int) $value : null;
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

        if ($relation !== null && $transfer->relationLoaded($relation)) {
            $unit = $transfer->{$relation};
            if ($unit) {
                return filled($unit->code ?? null) ? $unit->name.' · '.$unit->code : $unit->name;
            }
        }

        $options = HrmsEmployeeOrgPlacement::optionsForLevel($level, null);

        return $options[$id] ?? null;
    }
}
