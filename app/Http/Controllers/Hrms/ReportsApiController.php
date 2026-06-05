<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Services\Hrms\HrmsAttendanceReportService;
use App\Services\Hrms\HrmsEmployeeAnalyticsService;
use App\Support\HrmsDashboardMetrics;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class ReportsApiController extends BaseController
{
    public function __construct(
        private readonly HrmsAttendanceReportService $attendanceReports,
        private readonly HrmsEmployeeAnalyticsService $employeeAnalytics,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $on = isset($validated['date'])
            ? Carbon::parse($validated['date'])
            : Carbon::today();

        return response()->json(HrmsDashboardMetrics::snapshot($on));
    }

    public function attendanceDaily(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])->format('Y-m-d')
            : Carbon::today()->format('Y-m-d');

        return response()->json($this->attendanceReports->dailySummary($date));
    }

    public function attendanceMonthly(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return response()->json($this->attendanceReports->monthlySummaryForEmployee(
            (int) $validated['employee_id'],
            (int) $validated['year'],
            (int) $validated['month'],
        ));
    }

    public function attendanceLate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ]);

        return response()->json(
            $this->attendanceReports->lateArrivals($validated['date_from'], $validated['date_to'])
        );
    }

    public function attendanceAbsent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ]);

        return response()->json(
            $this->attendanceReports->absenteeReport($validated['date_from'], $validated['date_to'])
        );
    }

    public function attendanceMissingCheckOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date', 'required_without_all:date_from,date_to'],
            'date_from' => ['nullable', 'date', 'required_with:date_to'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from', 'required_with:date_from'],
        ]);

        $date = isset($validated['date']) ? Carbon::parse($validated['date'])->format('Y-m-d') : null;
        $dateFrom = isset($validated['date_from']) ? Carbon::parse($validated['date_from'])->format('Y-m-d') : null;
        $dateTo = isset($validated['date_to']) ? Carbon::parse($validated['date_to'])->format('Y-m-d') : null;

        return response()->json(
            $this->attendanceReports->missingCheckOut($date, $dateFrom, $dateTo)
        );
    }

    public function employeesEmploymentTypes(): JsonResponse
    {
        return response()->json([
            'types' => $this->employeeAnalytics->employmentTypeDistribution(),
        ]);
    }

    public function employeesStatusSummary(): JsonResponse
    {
        return response()->json([
            'statuses' => $this->employeeAnalytics->statusSummary(),
        ]);
    }
}
