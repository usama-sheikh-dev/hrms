<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Support\HrmsPayScaleGrades;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsDesignation extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.designations.edit-hrms-designation';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsDesignationResource::deleteSuccessNotification($action->getRecord())
                )
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsDesignation $designation */
        $designation = $this->record->load('employeeTypes');

        $this->data['name'] = (string) $designation->name;
        $this->data['payScaleGrade'] = $designation->payScaleGrade !== null && $designation->payScaleGrade !== ''
            ? (string) $designation->payScaleGrade
            : null;
        $this->data['allowsTimeScale'] = (bool) $designation->allowsTimeScale;
        $this->data['timeScaleBps'] = $designation->timeScaleBps !== null
            ? (string) $designation->timeScaleBps
            : null;
        $this->data['timeScaleDate'] = $designation->timeScaleDate?->format('d-m-Y');
        $this->data['employeeTypeId'] = filled($designation->employeeTypeId)
            ? (string) $designation->employeeTypeId
            : ($designation->employeeTypes->first()?->id
                ? (string) $designation->employeeTypes->first()->id
                : null);
        $this->data['status'] = in_array($designation->status ?? '', ['active', 'inactive'], true)
            ? $designation->status
            : 'active';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.designations.designation-form-fields'),
            ])
            ->columns(1);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-designation-form']);
    }

    public function updatedDataAllowsTimeScale(mixed $value): void
    {
        if (! (bool) $value) {
            $this->data['timeScaleBps'] = null;
            $this->data['timeScaleDate'] = null;

            return;
        }

        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Custom Blade binds to $this->data; Filament getState() has no field components.
        $data = array_merge($this->data ?? [], $data);

        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['payScaleGrade'] = HrmsPayScaleGrades::normalize(
            filled($data['payScaleGrade'] ?? null) ? (string) $data['payScaleGrade'] : null
        );
        $data['allowsTimeScale'] = (bool) ($this->data['allowsTimeScale'] ?? $data['allowsTimeScale'] ?? false);
        if ($data['allowsTimeScale']) {
            $bps = $this->data['timeScaleBps'] ?? $data['timeScaleBps'] ?? null;
            $data['timeScaleBps'] = filled($bps) ? (int) $bps : null;
            $data['timeScaleDate'] = CreateHrmsDesignation::normalizeTimeScaleDate(
                $this->data['timeScaleDate'] ?? $data['timeScaleDate'] ?? null
            );
        } else {
            $data['timeScaleBps'] = null;
            $data['timeScaleDate'] = null;
        }

        if (($this->record->status ?? '') === 'inactive') {
            $data['status'] = 'inactive';
        } else {
            $data['status'] = $this->record->status ?? 'active';
        }

        $data['employeeTypeId'] = filled($data['employeeTypeId'] ?? null)
            ? (int) $data['employeeTypeId']
            : null;

        return $data;
    }

    protected function beforeValidate(): void
    {
        if ((bool) ($this->data['allowsTimeScale'] ?? false)) {
            $this->data['timeScaleDate'] = CreateHrmsDesignation::normalizeTimeScaleDate($this->data['timeScaleDate'] ?? null);
        }

        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'data.payScaleGrade' => ['nullable', 'string', 'max:50'],
            'data.allowsTimeScale' => ['nullable', 'boolean'],
            'data.timeScaleBps' => [
                (bool) ($this->data['allowsTimeScale'] ?? false) ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:22',
            ],
            'data.timeScaleDate' => [
                (bool) ($this->data['allowsTimeScale'] ?? false) ? 'required' : 'nullable',
                'date',
            ],
        ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (employee create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        $fields = [
            'employeeTypeId' => 'Employment Type',
            'name' => 'Designation name',
        ];

        if ((bool) ($this->data['allowsTimeScale'] ?? false)) {
            $fields['timeScaleBps'] = 'Time Scale BPS';
            $fields['timeScaleDate'] = 'Set Date of Time Scale';
        }

        return $fields;
    }

    protected function afterSave(): void
    {
        /** @var HrmsDesignation $record */
        $record = $this->record;
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);

        if ($typeId > 0) {
            $record->employeeTypes()->sync([$typeId]);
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
            ->title(__('Designation updated successfully.'))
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
        return View::make('filament.resources.hrms.designations.partials.designation-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-designation-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Designations';

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Designation'),
        ];
    }
}
