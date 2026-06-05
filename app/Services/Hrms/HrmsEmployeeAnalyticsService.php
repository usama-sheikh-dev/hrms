<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use Illuminate\Support\Facades\DB;

/**
 * Read-only employee workforce analytics — queries stored employee rows only.
 */
final class HrmsEmployeeAnalyticsService
{
    /**
     * @return list<array{employeeTypeId: int|null, typeCode: string|null, typeName: string, headcount: int}>
     */
    public function employmentTypeDistribution(): array
    {
        return DB::table('hrms_employees as e')
            ->leftJoin('hrms_employee_types as t', 'e.employeeTypeId', '=', 't.id')
            ->where('e.status', 'active')
            ->where('e.isActive', true)
            ->select([
                'e.employeeTypeId',
                't.code as typeCode',
                DB::raw("COALESCE(t.name, 'Unassigned') as typeName"),
                DB::raw('COUNT(*) as headcount'),
            ])
            ->groupBy('e.employeeTypeId', 't.code', 't.name')
            ->orderByDesc('headcount')
            ->get()
            ->map(fn ($row): array => [
                'employeeTypeId' => $row->employeeTypeId !== null ? (int) $row->employeeTypeId : null,
                'typeCode' => $row->typeCode !== null ? (string) $row->typeCode : null,
                'typeName' => (string) $row->typeName,
                'headcount' => (int) $row->headcount,
            ])
            ->all();
    }

    /**
     * @return list<array{status: string, count: int}>
     */
    public function statusSummary(): array
    {
        return DB::table('hrms_employees')
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => (string) $row->status,
                'count' => (int) $row->count,
            ])
            ->all();
    }
}
