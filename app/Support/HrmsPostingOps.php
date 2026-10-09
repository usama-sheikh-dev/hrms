<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsPayScale;

/**
 * On Pay Scale (OPS): elevate incumbent one pay-scale step above the posting designation.
 */
final class HrmsPostingOps
{
    /**
     * Next pay scale for the employee's type: current designation payScale.sortOrder + 1.
     */
    public static function nextPayScale(
        mixed $currentDesignationId,
        mixed $employeeTypeId,
    ): ?HrmsPayScale {
        $designationId = filled($currentDesignationId) ? (int) $currentDesignationId : 0;
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;

        if ($designationId <= 0 || $typeId <= 0) {
            return null;
        }

        $current = HrmsDesignation::query()
            ->with(['payScale:id,employeeTypeId,name,sortOrder,status'])
            ->find($designationId, ['id', 'payScaleId']);

        $currentScale = $current?->payScale;
        if (! $currentScale || ! filled($currentScale->sortOrder)) {
            return null;
        }

        return HrmsPayScale::query()
            ->active()
            ->where('employeeTypeId', $typeId)
            ->where('sortOrder', ((int) $currentScale->sortOrder) + 1)
            ->orderBy('id')
            ->first();
    }

    public static function nextPayScaleLabel(
        mixed $currentDesignationId,
        mixed $employeeTypeId,
    ): string {
        $scale = self::nextPayScale($currentDesignationId, $employeeTypeId);

        return $scale ? trim((string) $scale->name) : '';
    }

    /**
     * Designations on the next OPS pay scale for the same employment type.
     *
     * @return array<int|string, string>
     */
    public static function designationOptions(
        mixed $currentDesignationId,
        mixed $employeeTypeId,
    ): array {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        $next = self::nextPayScale($currentDesignationId, $typeId);

        if (! $next || $typeId <= 0) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->where('payScaleId', (int) $next->getKey())
            ->where(function ($query) use ($typeId): void {
                $query->whereHas(
                    'employeeTypes',
                    fn ($q) => $q->where('hrms_employee_types.id', $typeId),
                )->orWhere('employeeTypeId', $typeId);
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $row): bool => trim((string) $row->name) !== '')
            ->unique(fn (HrmsDesignation $row): string => mb_strtolower(trim((string) $row->name)))
            ->sortBy(fn (HrmsDesignation $row): string => mb_strtolower((string) $row->name))
            ->values()
            ->mapWithKeys(fn (HrmsDesignation $row): array => [
                (string) $row->id => (string) $row->name,
            ])
            ->all();
    }

    public static function isAllowed(
        mixed $currentDesignationId,
        mixed $employeeTypeId,
    ): bool {
        return filled($currentDesignationId) && filled($employeeTypeId);
    }
}
