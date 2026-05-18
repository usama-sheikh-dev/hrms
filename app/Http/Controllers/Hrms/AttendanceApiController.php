<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use LogicException;

class AttendanceApiController extends BaseController
{
    public function __construct(
        private readonly HrmsAttendanceService $attendance
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = HrmsAttendance::query()
            ->with(['employee.department'])
            ->orderByDesc('attendanceDate')
            ->orderByDesc('id');

        if ($request->filled('employee_id')) {
            $query->where('employeeId', (int) $request->query('employee_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('date')) {
            $query->whereDate('attendanceDate', (string) $request->query('date'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('attendanceDate', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('attendanceDate', '<=', (string) $request->query('date_to'));
        }

        if ($request->filled('month')) {
            $month = (string) $request->query('month');
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                [$y, $m] = explode('-', $month);
                $query->whereYear('attendanceDate', (int) $y)->whereMonth('attendanceDate', (int) $m);
            }
        }

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function today(Request $request): JsonResponse
    {
        $date = Carbon::today()->format('Y-m-d');
        $rows = HrmsAttendance::query()
            ->with(['employee.department'])
            ->whereDate('attendanceDate', $date)
            ->orderBy('employeeId')
            ->get();

        return response()->json(['date' => $date, 'data' => $rows]);
    }

    public function todaySummary(Request $request): JsonResponse
    {
        return response()->json($this->attendance->todaySummary());
    }

    public function employeeHistory(Request $request, int $employeeId): JsonResponse
    {
        $query = HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->orderByDesc('attendanceDate');

        if ($request->filled('month')) {
            $month = (string) $request->query('month');
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                [$y, $m] = explode('-', $month);
                $query->whereYear('attendanceDate', (int) $y)->whereMonth('attendanceDate', (int) $m);
            }
        }

        return response()->json($query->paginate(min(max((int) $request->query('per_page', 50), 1), 200)));
    }

    public function monthlySummary(Request $request, int $employeeId): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $counts = $this->attendance->monthlyStatusCounts(
            $employeeId,
            (int) $validated['year'],
            (int) $validated['month']
        );

        return response()->json([
            'employeeId' => $employeeId,
            'year' => (int) $validated['year'],
            'month' => (int) $validated['month'],
            'counts' => $counts,
        ]);
    }

    public function departmentDay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:hrms_departments,id'],
            'date' => ['required', 'date'],
        ]);

        $employeeIds = HrmsEmployee::query()
            ->where('departmentId', $validated['department_id'])
            ->where('isActive', true)
            ->pluck('id');

        $rows = HrmsAttendance::query()
            ->with('employee')
            ->whereIn('employeeId', $employeeIds)
            ->whereDate('attendanceDate', $validated['date'])
            ->orderBy('employeeId')
            ->get();

        return response()->json([
            'departmentId' => (int) $validated['department_id'],
            'date' => $validated['date'],
            'data' => $rows,
        ]);
    }

    public function lateList(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ]);

        $rows = HrmsAttendance::query()
            ->with(['employee.department'])
            ->where('status', 'late')
            ->whereDate('attendanceDate', '>=', $validated['date_from'])
            ->whereDate('attendanceDate', '<=', $validated['date_to'])
            ->orderByDesc('attendanceDate')
            ->get();

        return response()->json($rows);
    }

    public function missingCheckOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $q = HrmsAttendance::query()
            ->with(['employee.department'])
            ->whereNotNull('checkInTime')
            ->whereNull('checkOutTime');

        if (! empty($validated['date'])) {
            $q->whereDate('attendanceDate', $validated['date']);
        } else {
            $q->whereDate('attendanceDate', Carbon::today());
        }

        return response()->json($q->orderByDesc('attendanceDate')->get());
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'note' => ['nullable', 'string', 'max:5000'],
            'at' => ['nullable', 'date'],
        ]);

        try {
            $at = isset($validated['at']) ? Carbon::parse($validated['at']) : null;
            $record = $this->attendance->checkIn(
                (int) $validated['employee_id'],
                $validated['note'] ?? null,
                $at,
                (int) $request->user()->getAuthIdentifier()
            );
        } catch (LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($record, 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'note' => ['nullable', 'string', 'max:5000'],
            'at' => ['nullable', 'date'],
        ]);

        try {
            $at = isset($validated['at']) ? Carbon::parse($validated['at']) : null;
            $record = $this->attendance->checkOut(
                (int) $validated['employee_id'],
                $validated['note'] ?? null,
                $at,
                (int) $request->user()->getAuthIdentifier()
            );
        } catch (LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($record);
    }

    public function manual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employeeId' => ['required', 'integer', 'exists:hrms_employees,id'],
            'attendanceDate' => ['required', 'date'],
            'checkInTime' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'checkOutTime' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'status' => ['required', Rule::in(['present', 'absent', 'late', 'half_day', 'on_leave'])],
            'checkInNote' => ['nullable', 'string', 'max:5000'],
            'checkOutNote' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $record = $this->attendance->saveManual(
                $validated,
                (int) $request->user()->getAuthIdentifier()
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($record);
    }
}
