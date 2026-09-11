<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveRequest;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveNature;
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

    /** @var list<array<string, mixed>> */
    public array $recentRequests = [];

    public ?string $createLeaveUrl = null;

    public ?string $fullHistoryUrl = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null
            && Hrms::can($user, 'HRMS_LEAVE', 'read')
            && HrmsLeaveAccess::authEmployeeId($user) !== null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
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
                    'typeName' => $r->leaveType
                        ? HrmsLeaveNature::typeNameForLeaveRequest($r)
                        : '—',
                    'typeBadgeClass' => $r->leaveType
                        ? HrmsLeaveNature::typeBadgeClassForLeaveRequest($r)
                        : 'bg-secondary/10 text-secondary',
                    'startDate' => $r->startDate?->format('Y-m-d'),
                    'endDate' => $r->endDate?->format('Y-m-d'),
                    'dateRange' => $r->displayDateRange(),
                    'totalDays' => (int) $r->totalDays,
                    'reason' => $r->displayReason(),
                    'attachmentFileName' => $r->attachmentFileName,
                    'recordedAt' => $r->createdAt?->format('Y-m-d'),
                    'recordedByName' => $r->displayRecordedByName(),
                    'status' => (string) $r->status,
                ];
            })
            ->all();

        $this->createLeaveUrl = HrmsLeaveRequestResource::canCreate()
            ? HrmsLeaveRequestResource::getUrl('create')
            : null;

        $user = auth()->user();
        $this->fullHistoryUrl = ($user && Hrms::isEssOnlyUser($user))
            ? null
            : HrmsLeaveRequestResource::getUrl('index');
    }
}
