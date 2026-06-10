<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Models\HrmsLeaveBalance;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use App\Services\Hrms\HrmsLeaveBalanceService;
use App\Services\Hrms\HrmsLeaveWorkflowService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveNature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use InvalidArgumentException;

class LeaveApiController extends BaseController
{
    public function __construct(
        private readonly HrmsLeaveWorkflowService $leave,
        private readonly HrmsLeaveBalanceService $balances,
    ) {}

    /** POST /hrms-api/leave/request */
    public function store(Request $request): JsonResponse
    {
        $onBehalf = HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers($request->user());

        $validated = $request->validate([
            'leave_type_id' => ['required', 'integer', 'exists:hrms_leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:65535'],
            'lfp_sub_type' => ['nullable', 'string', 'max:32'],
            'lfp_other_detail' => ['nullable', 'string', 'max:65535'],
            'ex_pakistan_purpose' => ['nullable', 'string', 'max:65535'],
            'employee_id' => $onBehalf
                ? ['required', 'integer', 'exists:hrms_employees,id']
                : ['prohibited'],
        ]);

        $employeeId = $onBehalf
            ? (int) $validated['employee_id']
            : (int) (HrmsLeaveAccess::authEmployeeId($request->user()) ?? 0);

        if ($employeeId < 1) {
            return response()->json(['message' => 'No employee profile is linked to this account.'], 422);
        }

        try {
            $req = $this->leave->submitRequest([
                'employeeId' => $employeeId,
                'leaveTypeId' => (int) $validated['leave_type_id'],
                'startDate' => $validated['start_date'],
                'endDate' => $validated['end_date'],
                'reason' => $validated['reason'] ?? null,
                'lfpSubType' => $validated['lfp_sub_type'] ?? null,
                'lfpOtherDetail' => $validated['lfp_other_detail'] ?? null,
                'exPakistanPurpose' => $validated['ex_pakistan_purpose'] ?? null,
            ], (int) $request->user()->getAuthIdentifier());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($req, 201);
    }

    /** GET /hrms-api/leave/requests */
    public function index(Request $request): JsonResponse
    {
        $query = HrmsLeaveRequest::query()->with(['employee', 'leaveType'])->orderByDesc('createdAt');

        if (! HrmsLeaveAccess::canViewAllLeaveRequests($request->user())) {
            $empId = HrmsLeaveAccess::authEmployeeId($request->user());
            if ($empId === null) {
                return response()->json(['data' => []]);
            }
            $query->where('employeeId', $empId);
        } elseif ($request->filled('employee_id')) {
            $query->where('employeeId', (int) $request->query('employee_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('endDate', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('startDate', '<=', (string) $request->query('date_to'));
        }

        $perPage = min(max((int) $request->query('per_page', 30), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    /** GET /hrms-api/leave/requests/pending */
    public function pending(Request $request): JsonResponse
    {
        $rows = HrmsLeaveRequest::query()
            ->with(['employee', 'leaveType'])
            ->where('status', 'pending')
            ->orderBy('createdAt')
            ->paginate(min(max((int) $request->query('per_page', 50), 1), 100));

        return response()->json($rows);
    }

    /** PATCH /hrms-api/leave/requests/{id}/approve */
    public function approve(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:65535'],
        ]);

        try {
            $req = $this->leave->approve($id, (int) $request->user()->getAuthIdentifier(), $validated['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($req);
    }

    /** PATCH /hrms-api/leave/requests/{id}/reject */
    public function reject(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:65535'],
        ]);

        try {
            $req = $this->leave->reject($id, (int) $request->user()->getAuthIdentifier(), $validated['note']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($req);
    }

    /** PATCH /hrms-api/leave/requests/{id}/cancel */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null
                && (
                    Hrms::ability($user, 'leave.update')
                    || Hrms::ability($user, 'leave.approve')
                    || HrmsLeaveAccess::mayCancelAnyPendingLeave($user)
                ),
            403
        );

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:65535'],
        ]);

        try {
            $req = $this->leave->cancel($id, (int) $user->getAuthIdentifier(), $validated['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($req);
    }

    /** GET /hrms-api/leave/balance/{employeeId} */
    public function balance(Request $request, int $employeeId): JsonResponse
    {
        if (! HrmsLeaveAccess::isHrOrAdmin($request->user())) {
            $mine = HrmsLeaveAccess::authEmployeeId($request->user());
            if ($mine === null || $mine !== $employeeId) {
                abort(403);
            }
        }

        $year = (int) $request->query('year', (string) now()->year);
        $this->balances->ensureBalancesForEmployeeYear($employeeId, $year);

        $rows = HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('year', $year)
            ->with('leaveType')
            ->orderBy('leaveTypeId')
            ->get();

        return response()->json([
            'employeeId' => $employeeId,
            'year' => $year,
            'balances' => $rows,
        ]);
    }

    /** GET /hrms-api/leave/types (helper for clients) */
    public function types(Request $request): JsonResponse
    {
        $types = HrmsLeaveType::query()->where('status', 'active')->orderBy('name')->get();

        return response()->json($types);
    }
}
