<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveRequest;
use App\Support\HrmsLeaveNature;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsLeaveRequest extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsLeaveRequestResource::class;

    protected string $view = 'filament.resources.hrms.leave-requests.view-hrms-leave-request';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load(['employee', 'leaveType', 'approvedByUser']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsLeaveRequest $leave */
        $leave = $this->record;
        $resource = static::getResource();

        $leaveTypeSummary = HrmsLeaveNature::displayForLeaveRequest($leave);

        return [
            'leave' => $leave,
            'leaveTypeSummary' => $leaveTypeSummary,
            'breadcrumbLabel' => __('View Leave Request'),
            'sectionLabel' => $resource::getNavigationLabel() ?? __('Leave Management'),
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($leave)
                ? $resource::getUrl('edit', ['record' => $leave])
                : null,
        ];
    }
}
