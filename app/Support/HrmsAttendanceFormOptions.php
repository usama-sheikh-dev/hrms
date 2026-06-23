<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAttendance;
use App\Models\HrmsDesignation;
use App\Models\HrmsOrgWing;

final class HrmsAttendanceFormOptions
{
    /**
     * @return list<array{id: string, name: string}>
     */
    public static function wingOptions(): array
    {
        return HrmsOrgWing::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name')
            ->filter()
            ->unique()
            ->values()
            ->map(fn (string $name): array => ['id' => $name, 'name' => $name])
            ->all();
    }

    /**
     * Designation options for the sheet "Title" field.
     *
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptions(?string $wingName = null): array
    {
        $wingName = trim((string) $wingName);
        if ($wingName === '') {
            return [];
        }

        $wingId = HrmsOrgWing::query()->where('name', $wingName)->value('id');
        if (! $wingId) {
            return [];
        }

        $names = HrmsDesignation::query()
            ->active()
            ->where('orgWingId', $wingId)
            ->orderBy('name')
            ->pluck('name')
            ->merge(
                HrmsAttendance::query()
                    ->where('wing', $wingName)
                    ->whereNotNull('employeeTitle')
                    ->where('employeeTitle', '!=', '')
                    ->distinct()
                    ->pluck('employeeTitle')
            )
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return $names
            ->map(fn (string $name): array => ['id' => $name, 'name' => $name])
            ->all();
    }
}
