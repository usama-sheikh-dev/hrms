<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\Concerns\NormalizesLeavePayload;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Models\HrmsLeaveRequest;
use App\Services\Hrms\HrmsLeaveWorkflowService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EditHrmsLeaveRequest extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use NormalizesLeavePayload;

    protected static string $resource = HrmsLeaveRequestResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsLeaveRequest $lr */
        $lr = $this->record;

        abort_unless($lr->status === 'pending' && HrmsLeaveRequestResource::canEdit($lr), 403);

        $this->data['employeeId'] = (int) $lr->employeeId;
        $this->data['leaveTypeId'] = (int) $lr->leaveTypeId;
        $this->data['startDate'] = $lr->startDate?->format('d-m-Y') ?? '';
        $this->data['endDate'] = $lr->endDate?->format('d-m-Y') ?? '';
        $this->data['reason'] = (string) ($lr->reason ?? '');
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
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var HrmsLeaveRequest $record */
        $merged = $this->mergeLivewireLeaveData($data);

        try {
            app(HrmsLeaveWorkflowService::class)->updatePendingRequest($record, $merged, (int) auth()->id());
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
        return Notification::make()
            ->success()
            ->title(__('Leave request updated.'))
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
        return View::make('filament.resources.hrms.leave-requests.partials.leave-request-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-leave-request-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Leave requests';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Edit leave request',
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit leave request (pending)',
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
