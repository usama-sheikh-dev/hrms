<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\Concerns\CalculatesLeavePeriodDays;
use App\Filament\Resources\HrmsLeaveRequests\Concerns\NormalizesLeavePayload;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveRequest;
use App\Services\Hrms\HrmsLeaveWorkflowService;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use App\Support\HrmsLeaveAttachmentStorage;
use App\Support\HrmsLeaveNature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\WithFileUploads;

class EditHrmsLeaveRequest extends EditRecord
{
    use CalculatesLeavePeriodDays;
    use InteractsWithHrmsFilamentTheme;
    use NormalizesLeavePayload;
    use WithFileUploads;

    protected static string $resource = HrmsLeaveRequestResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.leave-requests.edit-hrms-leave-request';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as org-unit / employee create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.leave-requests.leave-request-form-fields'),
            ])
            ->columns(1);
    }

    /**
     * Required fields for Alpine "Missing:" line (registration_sys form-action-row pattern).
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

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsLeaveRequest $lr */
        $lr = $this->record;

        abort_unless($lr->status === 'pending' && HrmsLeaveRequestResource::canEdit($lr), 403);

        $this->data['employeeId'] = (int) $lr->employeeId;
        $this->data['leaveTypeId'] = (int) $lr->leaveTypeId;
        $this->data['lfpSubType'] = (string) ($lr->lfpSubType ?? '');
        $this->data['lfpOtherDetail'] = (string) ($lr->lfpOtherDetail ?? '');
        $this->data['exPakistanPurpose'] = (string) ($lr->exPakistanPurpose ?? '');
        $this->data['startDate'] = $lr->startDate?->format('d-m-Y') ?? '';
        $this->data['endDate'] = $lr->endDate?->format('d-m-Y') ?? '';
        $this->data['totalDays'] = (int) $lr->totalDays;
        $this->data['reason'] = $lr->displayReason();
        $this->data['supportingDocument'] = null;
        $this->data['existingAttachmentPath'] = $lr->attachmentFilePath;
        $this->data['existingAttachmentName'] = $lr->attachmentFileName;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.leaveTypeId' => ['required', 'integer', 'exists:hrms_leave_types,id'],
            'data.startDate' => ['required', 'string'],
            'data.endDate' => ['required', 'string'],
            'data.reason' => ['nullable', 'string', 'max:65535'],
            'data.lfpSubType' => ['nullable', 'string', 'max:32'],
            'data.lfpOtherDetail' => ['nullable', 'string', 'max:65535'],
            'data.exPakistanPurpose' => ['nullable', 'string', 'max:65535'],
            'data.supportingDocument' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ]);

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
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var HrmsLeaveRequest $record */
        $merged = $this->mergeLivewireLeaveData($data);
        $attachment = $merged['supportingDocument'] ?? null;
        unset($merged['supportingDocument'], $merged['existingAttachmentPath'], $merged['existingAttachmentName']);

        try {
            app(HrmsLeaveWorkflowService::class)->updatePendingRequest($record, $merged, (int) auth()->id());
            HrmsLeaveAttachmentStorage::storeForLeaveRequest($record, $attachment);
            $record->refresh();

            return $record;
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'data.startDate' => [$e->getMessage()],
            ]);
        }
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function afterSave(): void
    {
        HrmsPageAlert::success(__('Leave request updated.'));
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
        // Footer is rendered inside the edit Blade .box (employee / org-unit pattern).
        return View::make('filament.resources.hrms.leave-requests.partials.leave-request-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-leave-request-form-footer w-full hidden',
            ]);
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

        return [
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Leave Management',
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit leave request (pending)',
        ];
    }
}
