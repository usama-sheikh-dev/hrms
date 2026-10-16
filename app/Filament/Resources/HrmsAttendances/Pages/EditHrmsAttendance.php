<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\Concerns\NormalizesAttendancePayload;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Services\Hrms\HrmsAttendanceService;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;

class EditHrmsAttendance extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use NormalizesAttendancePayload;

    protected static string $resource = HrmsAttendanceResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.attendances.edit-hrms-attendance';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as org-unit / leave-request).
        return $schema
            ->components([
                View::make('filament.resources.hrms.attendances.attendance-form-fields'),
            ])
            ->columns(1);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $employee = $this->record->employee
            ?? \App\Models\HrmsEmployee::query()->find($this->record->employeeId);

        $this->data['employeeId'] = (int) $this->record->employeeId;
        $this->data['attendanceDate'] = $this->record->attendanceDate?->format('d-m-Y') ?? '';
        $this->data['checkInTime'] = $this->record->checkInTime
            ? substr((string) $this->record->checkInTime, 0, 5)
            : '';
        $this->data['checkOutTime'] = $this->record->checkOutTime
            ? substr((string) $this->record->checkOutTime, 0, 5)
            : '';
        $this->data['attendanceTypeId'] = (string) ($this->record->attendanceTypeId
            ?? HrmsAttendanceStatuses::idForName(HrmsAttendanceStatuses::ABSENT)
            ?? '');
        $this->data['wing'] = (string) (
            $this->record->displayWing()
            ?: ($this->record->wing ?? '')
        );
        $this->data['employeeTitle'] = (string) (
            $this->record->displayDesignation()
            ?: ($this->record->employeeTitle ?? '')
        );
        $this->data['employeeTypeId'] = (string) (
            $employee?->employeeTypeId
            ?? ''
        );
        $this->data['checkInNote'] = (string) ($this->record->checkInNote ?? '');
        $this->data['checkOutNote'] = (string) ($this->record->checkOutNote ?? '');
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'data.employeeTitle' => ['required', 'string', 'max:150'],
            'data.employeeId' => ['required', 'integer', 'exists:hrms_employees,id'],
            'data.checkInTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.checkOutTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.attendanceTypeId' => ['required', 'integer', 'exists:hrms_attendance_types,id'],
            'data.checkInNote' => ['nullable', 'string', 'max:65535'],
            'data.checkOutNote' => ['nullable', 'string', 'max:65535'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $merged = $this->mergeLivewireAttendanceData($data);
        $merged['employeeId'] = (int) $record->employeeId;
        $merged['attendanceDate'] = $record->attendanceDate?->format('Y-m-d')
            ?? $this->parseAttendanceDateToYmd($merged['attendanceDate'] ?? '');

        $merged = $this->normalizeAttendanceTimesAndDate($merged);
        $merged = $this->syncAttendanceWingFromEmployee($merged);

        app(HrmsAttendanceService::class)->saveManual($merged, (int) auth()->id());
        $record->refresh();

        return $record;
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
        HrmsPageAlert::success(__('Attendance updated.'));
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
        // Actions are rendered in the custom Blade (Cancel / Update + Missing:).
        return View::make('filament.resources.hrms.attendances.partials.attendance-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-attendance-form-footer w-full hidden',
            ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (org-unit / leave-request pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'employeeTypeId' => 'Employment type',
            'employeeTitle' => 'Designation',
            'employeeId' => 'Employee',
            'attendanceTypeId' => 'Status',
        ];
    }

    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-attendance-form']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Attendance';

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Edit Attendance Record'),
        ];
    }
}
