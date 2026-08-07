<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use Illuminate\Database\Eloquent\Builder;

final class HrmsAttendanceFormOptions
{
    /**
     * Employment types for the manual attendance cascade.
     * AD-II owns Attendance for the whole workforce — show every listed type.
     *
     * @return list<array{id: int|string, name: string}>
     */
    public static function employmentTypeOptions(): array
    {
        return HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (HrmsEmployeeType $type): array => [
                'id' => (int) $type->id,
                'name' => (string) $type->formLabel,
            ])
            ->values()
            ->all();
    }

    /**
     * Designation titles linked to the selected employment type (pivot catalog).
     *
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptions(mixed $employeeTypeId = null): array
    {
        if (! filled($employeeTypeId)) {
            return [];
        }

        $byId = HrmsDesignation::selectOptionsForEmployeeType($employeeTypeId);

        // Unique by display name; value stored on attendance is the title string.
        $seen = [];
        $options = [];
        foreach ($byId as $name) {
            $label = trim((string) $name);
            if ($label === '') {
                continue;
            }
            $key = mb_strtolower($label);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $options[] = ['id' => $label, 'name' => $label];
        }

        usort($options, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $options;
    }

    /**
     * Active employees for the selected employment type + designation title.
     *
     * @return list<array{id: int|string, name: string}>
     */
    public static function employeeOptions(
        mixed $employeeTypeId = null,
        ?string $designationName = null,
    ): array {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        $designationName = trim((string) $designationName);

        if ($typeId <= 0 || $designationName === '') {
            return [];
        }

        $query = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->where('employeeTypeId', $typeId);

        // Attendance is AD-II’s module for all employment types — do not apply AD type ownership.

        self::constrainEmployeesByEmploymentTypeAndDesignation($query, $typeId, $designationName);

        return $query
            ->orderBy('fullName')
            ->get(['id', 'fullName', 'employeeCode'])
            ->map(fn (HrmsEmployee $e): array => [
                'id' => $e->id,
                'name' => ($e->employeeCode ? $e->employeeCode.' — ' : '').$e->full_name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    public static function constrainEmployeesByEmploymentTypeAndDesignation(
        Builder $query,
        int $employeeTypeId,
        string $designationName = '',
    ): void {
        if ($employeeTypeId <= 0) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('employeeTypeId', $employeeTypeId);

        $designationName = trim($designationName);
        if ($designationName !== '') {
            $query->whereHas(
                'designation',
                fn (Builder $dq) => $dq->where('name', $designationName),
            );
        }
    }

    public static function employmentTypeName(mixed $employeeTypeId): ?string
    {
        if (! filled($employeeTypeId)) {
            return null;
        }

        $name = HrmsEmployeeType::query()->whereKey((int) $employeeTypeId)->value('name');

        return $name !== null ? (string) $name : null;
    }
}
