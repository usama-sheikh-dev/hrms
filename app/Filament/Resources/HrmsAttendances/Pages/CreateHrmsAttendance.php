<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAttendances\Concerns\NormalizesAttendancePayload;
use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;
use App\Services\Hrms\HrmsAttendanceService;
use App\Support\HrmsAttendanceStatuses;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CreateHrmsAttendance extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use NormalizesAttendancePayload;

    protected static string $resource = HrmsAttendanceResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['attendanceDate'] = $this->data['attendanceDate'] ?? now()->format('d-m-Y');
        $this->data['status'] = $this->data['status'] ?? 'Absent';
        $this->data['wing'] = $this->data['wing'] ?? '';
        $this->data['employeeTitle'] = $this->data['employeeTitle'] ?? '';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.employeeId' => ['required', 'integer', 'exists:hrms_employees,id'],
            'data.wing' => ['required', 'string', 'max:150'],
            'data.employeeTitle' => ['required', 'string', 'max:150'],
            'data.attendanceDate' => ['required', 'string'],
            'data.checkInTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.checkOutTime' => ['nullable', 'string', 'max:8', 'regex:/^$|^\d{2}:\d{2}(:\d{2})?$/'],
            'data.status' => ['required', 'string', Rule::in(HrmsAttendanceStatuses::SHEET_STATUSES)],
            'data.checkInNote' => ['nullable', 'string', 'max:65535'],
            'data.checkOutNote' => ['nullable', 'string', 'max:65535'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $merged = $this->mergeLivewireAttendanceData($data);
        $merged = $this->normalizeAttendanceTimesAndDate($merged);

        return app(HrmsAttendanceService::class)->saveManual($merged, (int) auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Attendance record saved.'))
            ->seconds(6);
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
        return View::make('filament.resources.hrms.attendances.partials.attendance-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-attendance-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Attendance records';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Manual attendance entry'),
            'backLabel' => __('Back to :section', ['section' => $plural]),
        ];
    }
}
