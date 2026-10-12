<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Pages;

use App\Filament\Pages\MyHrmsLeave;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\Concerns\CalculatesLeavePeriodDays;
use App\Filament\Resources\HrmsLeaveRequests\Concerns\NormalizesLeavePayload;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveRequest;
use App\Services\Hrms\HrmsLeaveWorkflowService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveNature;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use App\Support\HrmsLeaveAttachmentStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\WithFileUploads;

class CreateHrmsLeaveRequest extends CreateRecord
{
    use CalculatesLeavePeriodDays;
    use InteractsWithHrmsFilamentTheme;
    use NormalizesLeavePayload;
    use WithFileUploads;

    protected static string $resource = HrmsLeaveRequestResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * ESS users cannot list Leave Management, but they may still open this form.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return HrmsLeaveRequestResource::canCreate();
    }

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.leave-requests.create-hrms-leave-request';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as employee / org-unit create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.leave-requests.leave-request-form-fields'),
            ])
            ->columns(1);
    }

    public function updatedDataLeaveTypeId(mixed $value): void
    {
        $this->data['leaveTypeId'] = $value !== null && $value !== '' ? (int) $value : '';

        if (! HrmsLeaveNature::isLfpType((int) ($this->data['leaveTypeId'] ?? 0))) {
            $this->data['lfpSubType'] = '';
            $this->data['lfpOtherDetail'] = '';
        }

        if (! HrmsLeaveNature::isExPakistanType((int) ($this->data['leaveTypeId'] ?? 0))) {
            $this->data['exPakistanPurpose'] = '';
        }
    }

    public function updatedDataLfpSubType(): void
    {
        if (($this->data['lfpSubType'] ?? '') !== HrmsLeaveNature::LFP_OTHER) {
            $this->data['lfpOtherDetail'] = '';
        }
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['startDate'] = $this->data['startDate'] ?? now()->format('d-m-Y');
        $this->data['endDate'] = $this->data['endDate'] ?? now()->format('d-m-Y');
        $this->syncTotalDaysFromFormDates();
        $this->data['leaveTypeId'] = $this->data['leaveTypeId'] ?? '';
        $this->data['lfpSubType'] = $this->data['lfpSubType'] ?? '';
        $this->data['lfpOtherDetail'] = $this->data['lfpOtherDetail'] ?? '';
        $this->data['exPakistanPurpose'] = $this->data['exPakistanPurpose'] ?? '';
        $this->data['reason'] = $this->data['reason'] ?? '';
        $this->data['supportingDocument'] = $this->data['supportingDocument'] ?? null;

        if (! HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())) {
            $this->data['employeeId'] = HrmsLeaveAccess::authEmployeeId(auth()->user());
        }
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function beforeValidate(): void
    {
        $rules = [
            'data.leaveTypeId' => ['required', 'integer', 'exists:hrms_leave_types,id'],
            'data.startDate' => ['required', 'string'],
            'data.endDate' => ['required', 'string'],
            'data.reason' => ['required', 'string', 'max:65535'],
            'data.lfpSubType' => ['nullable', 'string', 'max:32'],
            'data.lfpOtherDetail' => ['nullable', 'string', 'max:65535'],
            'data.exPakistanPurpose' => ['nullable', 'string', 'max:65535'],
            'data.supportingDocument' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ];

        $rules['data.employeeId'] = ['required', 'integer', 'exists:hrms_employees,id'];

        $this->validate($rules);

        try {
            HrmsLeaveNature::assertNatureFields($this->mergeLivewireLeaveData([]));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'data.leaveTypeId' => [$e->getMessage()],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $merged = $this->mergeLivewireLeaveData($data);

        if (! HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())) {
            $merged['employeeId'] = HrmsLeaveAccess::authEmployeeId(auth()->user());
        }

        if (empty($merged['employeeId'])) {
            throw ValidationException::withMessages([
                'data.employeeId' => ['Your account is not linked to an employee profile, or select an employee.'],
            ]);
        }

        $user = auth()->user();
        $displayName = HrmsLeaveRequest::formatDisplayRecordedByName(
            (string) ($user?->name ?? $user?->email ?? 'HR')
        );
        $merged['recordedByName'] = $displayName !== '' ? $displayName : 'HR';

        $attachment = $merged['supportingDocument'] ?? null;
        unset($merged['supportingDocument'], $merged['existingAttachmentPath'], $merged['existingAttachmentName']);

        try {
            HrmsLeaveAccess::assertEmployeeMaySubmitLeaveFor($user, (int) ($merged['employeeId'] ?? 0));

            if (HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers($user)) {
                $record = app(HrmsLeaveWorkflowService::class)->recordManualLeave($merged, (int) auth()->id());
            } else {
                $record = app(HrmsLeaveWorkflowService::class)->submitRequest($merged, (int) auth()->id());
            }

            HrmsLeaveAttachmentStorage::storeForLeaveRequest($record, $attachment);

            if (! HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers($user)) {
                $record->recordedByName = $merged['recordedByName'] ?? $record->recordedByName;
                $record->entrySource = 'ess';
                $record->save();
            }

            return $record->fresh(['employee', 'leaveType']);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'data.startDate' => [$e->getMessage()],
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->leavePortalIndexUrl();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        HrmsPageAlert::success(
            HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())
                ? __('Leave recorded in the system.')
                : __('Leave request submitted (pending approval).')
        );
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        // Footer is rendered inside the create Blade .box (employee / org-unit pattern).
        return View::make('filament.resources.hrms.leave-requests.partials.leave-request-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-leave-request-form-footer w-full hidden',
            ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (employee / org-unit create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        $fields = [
            'leaveTypeId' => 'Leave type',
            'startDate' => 'From Date',
            'endDate' => 'To Date',
            'reason' => 'Reason / details',
        ];

        if (HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())) {
            $fields = ['employeeId' => 'Employee'] + $fields;
        }

        $leaveTypeId = (int) ($this->data['leaveTypeId'] ?? 0);

        if (HrmsLeaveNature::isLfpType($leaveTypeId)) {
            $fields['lfpSubType'] = 'Leave on Full Pay (LFP) type';

            if (($this->data['lfpSubType'] ?? '') === HrmsLeaveNature::LFP_OTHER) {
                $fields['lfpOtherDetail'] = 'Other (specify)';
            }
        }

        if (HrmsLeaveNature::isExPakistanType($leaveTypeId)) {
            $fields['exPakistanPurpose'] = 'Purpose';
        }

        return $fields;
    }

    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-leave-request-form']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $singular = $resource::getModelLabel() ?? 'Leave record';
        $ess = Hrms::isEssOnlyUser(auth()->user());
        $onBehalf = HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user());

        return [
            'sectionLabel' => $ess
                ? __('Leave')
                : ($resource::getNavigationLabel() ?? 'Leave Management'),
            'pageLabel' => $ess
                ? __('Submit leave request')
                : ($onBehalf ? 'Record leave' : 'New '.$singular),
            'listUrl' => $this->leavePortalIndexUrl(),
            'boxTitle' => $ess
                ? __('Submit leave request')
                : ($onBehalf ? 'Record leave' : 'New '.$singular),
        ];
    }

    private function leavePortalIndexUrl(): string
    {
        if (Hrms::isEssOnlyUser(auth()->user())) {
            return MyHrmsLeave::getUrl();
        }

        return static::getResource()::getUrl('index');
    }
}
