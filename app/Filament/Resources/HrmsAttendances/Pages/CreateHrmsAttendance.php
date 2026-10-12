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
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;

class CreateHrmsAttendance extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use NormalizesAttendancePayload;

    protected static string $resource = HrmsAttendanceResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.attendances.create-hrms-attendance';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as org-unit / leave-request create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.attendances.attendance-form-fields'),
            ])
            ->columns(1);
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['attendanceDate'] = $this->data['attendanceDate'] ?? now()->format('d-m-Y');
        $this->data['attendanceTypeId'] = $this->data['attendanceTypeId']
            ?? (string) (HrmsAttendanceStatuses::idForName(HrmsAttendanceStatuses::ABSENT) ?? '');
        $this->data['employeeTypeId'] = $this->data['employeeTypeId'] ?? '';
        $this->data['employeeTitle'] = $this->data['employeeTitle'] ?? '';
        $this->data['employeeId'] = $this->data['employeeId'] ?? '';
        $this->data['wing'] = $this->data['wing'] ?? '';
        $this->data['checkInTime'] = $this->data['checkInTime'] ?? '';
        $this->data['checkOutTime'] = $this->data['checkOutTime'] ?? '';
        $this->data['checkInNote'] = $this->data['checkInNote'] ?? '';
        $this->data['checkOutNote'] = $this->data['checkOutNote'] ?? '';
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
            'data.attendanceDate' => ['required', 'string'],
            'data.checkInTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.checkOutTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.attendanceTypeId' => ['required', 'integer', 'exists:hrms_attendance_types,id'],
            'data.checkInNote' => ['nullable', 'string', 'max:65535'],
            'data.checkOutNote' => ['nullable', 'string', 'max:65535'],
        ]);

        $ymd = $this->parseAttendanceDateToYmd($this->data['attendanceDate'] ?? '');
        $this->assertAttendanceDateNotFuture($ymd);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $merged = $this->mergeLivewireAttendanceData($data);
        $merged = $this->normalizeAttendanceTimesAndDate($merged);
        $this->assertAttendanceDateNotFuture((string) ($merged['attendanceDate'] ?? ''));
        $merged = $this->syncAttendanceWingFromEmployee($merged);

        return app(HrmsAttendanceService::class)->saveManual($merged, (int) auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        HrmsPageAlert::success(__('Attendance record saved.'));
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
        // Actions are rendered in the custom Blade (Cancel / Save + Missing:).
        return View::make('filament.resources.hrms.attendances.partials.attendance-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-attendance-form-footer w-full hidden',
            ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (org-unit / leave-request create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'employeeTypeId' => 'Employment type',
            'employeeTitle' => 'Designation',
            'employeeId' => 'Employee',
            'attendanceDate' => 'Date',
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
        $plural = $resource::getPluralModelLabel() ?? 'Attendance records';

        return [
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Manual attendance entry'),
        ];
    }
}
