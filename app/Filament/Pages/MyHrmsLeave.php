<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveBalance;
use App\Models\HrmsLeaveRequest;
use App\Services\Hrms\HrmsLeaveBalanceService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyHrmsLeave extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My leave';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_LEAVE_REQUESTS;

    protected static ?string $slug = HrmsRouting::PAGE_MY_LEAVE_REQUESTS;

    protected string $view = 'filament.pages.my-hrms-leave';

    public int $balanceYear;

    /** @var list<array<string, mixed>> */
    public array $balanceRows = [];

    /** @var list<array<string, mixed>> */
    public array $recentRequests = [];

    /** @var list<array{label: string, remaining: int, icon: string}> */
    public array $balanceCards = [];

    public ?string $createLeaveUrl = null;

    public ?string $fullHistoryUrl = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null
            && Hrms::can($user, 'HRMS_LEAVE', 'read')
            && HrmsLeaveAccess::authEmployeeId($user) !== null;
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        $year = (int) now()->year;

        app(HrmsLeaveBalanceService::class)->ensureBalancesForEmployeeYear($empId, $year);

        $this->balanceYear = $year;

        $this->balanceRows = HrmsLeaveBalance::query()
            ->where('employeeId', $empId)
            ->where('year', $year)
            ->with('leaveType')
            ->orderBy('leaveTypeId')
            ->get()
            ->map(function (HrmsLeaveBalance $b): array {
                $total = (int) $b->totalDays;
                $used = (int) $b->usedDays;
                $remaining = $b->remainingDays !== null ? (int) $b->remainingDays : max(0, $total - $used);

                return [
                    'typeName' => (string) ($b->leaveType?->name ?? '—'),
                    'totalDays' => $total,
                    'usedDays' => $used,
                    'remainingDays' => $remaining,
                ];
            })
            ->all();

        $iconByType = [
            'casual' => 'ri-sun-line',
            'sick' => 'ri-heart-pulse-line',
            'annual' => 'ri-flight-takeoff-line',
            'emergency' => 'ri-alarm-warning-line',
        ];

        $this->balanceCards = collect($this->balanceRows)->map(function (array $row) use ($iconByType): array {
            $key = strtolower((string) $row['typeName']);
            $icon = 'ri-calendar-line';
            foreach ($iconByType as $needle => $cls) {
                if (str_contains($key, $needle)) {
                    $icon = $cls;
                    break;
                }
            }

            return [
                'label' => $row['typeName'],
                'remaining' => $row['remainingDays'],
                'icon' => $icon,
            ];
        })->all();

        $this->recentRequests = HrmsLeaveRequest::query()
            ->where('employeeId', $empId)
            ->with('leaveType')
            ->orderByDesc('createdAt')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(function (HrmsLeaveRequest $r): array {
                return [
                    'id' => $r->id,
                    'typeName' => (string) ($r->leaveType?->name ?? '—'),
                    'startDate' => $r->startDate?->format('Y-m-d'),
                    'endDate' => $r->endDate?->format('Y-m-d'),
                    'totalDays' => (int) $r->totalDays,
                    'reason' => (string) ($r->reason ?? ''),
                    'attachmentFileName' => $r->attachmentFileName,
                    'recordedAt' => $r->createdAt?->format('Y-m-d'),
                    'recordedByName' => $r->recordedByName,
                    'status' => (string) $r->status,
                ];
            })
            ->all();

        $this->createLeaveUrl = null;

        $this->fullHistoryUrl = HrmsLeaveRequestResource::getUrl('index');
    }
}
