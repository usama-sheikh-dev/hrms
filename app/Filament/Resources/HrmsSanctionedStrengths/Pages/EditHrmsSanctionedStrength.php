<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Services\Hrms\HrmsSanctionedStrengthPostSync;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\ValidationException;

class EditHrmsSanctionedStrength extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.edit-hrms-sanctioned-strength';

    public ?string $returnEmployeeTypeId = null;

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            \Filament\Actions\Action::make('activate')
                ->label('Active')
                ->modalHeading('Active')
                ->modalDescription('Mark this sanctioned strength as active again?')
                ->modalSubmitActionLabel('Active')
                ->requiresConfirmation()
                ->visible(fn (): bool => HrmsSanctionedStrengthResource::canEnable($this->getRecord()))
                ->button()
                ->color('success')
                ->extraAttributes(['class' => $btnOutline.' !border-success/30 text-success hover:bg-success/5'])
                ->action(function (): void {
                    /** @var HrmsSanctionedStrength $record */
                    $record = $this->getRecord();
                    $record->status = 'active';
                    $record->save();
                    $this->data['status'] = 'active';
                    HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);

                    HrmsSanctionedStrengthResource::flashActivateSuccess($record);
                    $this->redirect($this->getRedirectUrl());
                }),
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    /** @var HrmsSanctionedStrength $record */
                    $record = $this->getRecord();
                    HrmsRegularDeputationMirror::syncSanctionedStrengthStatus($record);
                    HrmsSanctionedStrengthResource::flashDeleteSuccess($record);
                })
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

        /** @var HrmsSanctionedStrength $strength */
        $strength = $this->record;

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        $resolvedTypeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId)
            ?? HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId(
                filled($strength->employeeTypeId) ? (int) $strength->employeeTypeId : null
            );
        $this->returnEmployeeTypeId = $resolvedTypeId !== null
            ? (string) $resolvedTypeId
            : (filled($strength->employeeTypeId) ? (string) $strength->employeeTypeId : null);

        $this->data['employeeTypeId'] = filled($this->returnEmployeeTypeId)
            ? (string) $this->returnEmployeeTypeId
            : (filled($strength->employeeTypeId) ? (string) $strength->employeeTypeId : null);
        $this->data['projectId'] = filled($strength->projectId) ? (string) $strength->projectId : null;
        $this->data['designationId'] = filled($strength->designationId) ? (string) $strength->designationId : null;
        $this->data['sanctioned'] = (string) (int) $strength->sanctioned;
        $this->data['contingentSlots'] = (string) (int) $strength->contingentSlots;
        $this->data['remarks'] = (string) ($strength->remarks ?? '');
        $this->data['status'] = in_array($strength->status ?? '', ['active', 'inactive'], true)
            ? $strength->status
            : 'active';

        if (HrmsEmployeeTypeCatalog::isDeputationTypeId($strength->employeeTypeId)) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);
        }
    }

    public function updatedDataProjectId(): void
    {
        // Keep designation if still valid for the new project; otherwise clear.
        $options = $this->designationOptions();
        $current = (string) ($this->data['designationId'] ?? '');
        if ($current !== '' && ! array_key_exists($current, $options)) {
            $this->data['designationId'] = null;
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.sanctioned-strengths.sanctioned-strength-form-fields'),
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
        return array_merge(parent::getPageClasses(), ['hrms-sanctioned-strength-form']);
    }

    public function requiresProject(): bool
    {
        return HrmsSanctionedStrengthResource::isContractType(
            $this->returnEmployeeTypeId ?? $this->data['employeeTypeId'] ?? null
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = array_merge($this->data ?? [], $data);

        /** @var HrmsSanctionedStrength $record */
        $record = $this->record;

        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (int) ($record->employeeTypeId ?? 0);

        $data['employeeTypeId'] = $typeId > 0 ? $typeId : (int) $record->employeeTypeId;
        $data['projectId'] = $this->requiresProject() && filled($data['projectId'] ?? null)
            ? (int) $data['projectId']
            : null;
        $data['designationId'] = filled($data['designationId'] ?? null)
            ? (int) $data['designationId']
            : (int) $record->designationId;
        $data['sanctioned'] = max(0, (int) ($data['sanctioned'] ?? 0));
        $data['contingentSlots'] = max(0, min((int) ($data['contingentSlots'] ?? 0), $data['sanctioned']));
        $data['remarks'] = filled($data['remarks'] ?? null) ? (string) $data['remarks'] : null;
        $data['sortOrder'] = (int) ($record->sortOrder ?? 0);
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : ($record->status ?? 'active');

        $this->data['employeeTypeId'] = (string) $data['employeeTypeId'];
        $this->data['status'] = $data['status'];

        return $data;
    }

    protected function beforeValidate(): void
    {
        if (filled($this->returnEmployeeTypeId) && ! filled($this->data['employeeTypeId'] ?? null)) {
            $this->data['employeeTypeId'] = (string) $this->returnEmployeeTypeId;
        }

        $typeId = (int) ($this->data['employeeTypeId'] ?? $this->returnEmployeeTypeId ?? 0);
        $designationId = (int) ($this->data['designationId'] ?? 0);
        $projectId = $this->requiresProject() && filled($this->data['projectId'] ?? null)
            ? (int) $this->data['projectId']
            : null;
        $recordId = (int) ($this->record?->getKey() ?? 0);

        $rules = [
            'data.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'data.designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'data.sanctioned' => ['required', 'integer', 'min:0', 'max:99999'],
            'data.contingentSlots' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'data.remarks' => ['nullable', 'string', 'max:2000'],
            'data.status' => ['required', 'in:active,inactive'],
        ];

        if ($this->requiresProject()) {
            $rules['data.projectId'] = ['required', 'integer', 'exists:hrms_projects,id'];
        } else {
            $rules['data.projectId'] = ['nullable'];
        }

        $this->validate($rules);

        if ($typeId > 0 && $designationId > 0
            && HrmsSanctionedStrengthResource::uniquenessQuery($typeId, $designationId, $projectId, $recordId)->exists()
        ) {
            throw ValidationException::withMessages([
                'data.designationId' => __('This designation already has sanctioned strength for this employment type'.($projectId ? ' and project' : '').'.'),
            ]);
        }

        $contingent = (int) ($this->data['contingentSlots'] ?? 0);
        $sanctioned = (int) ($this->data['sanctioned'] ?? 0);
        if ($contingent > $sanctioned) {
            throw ValidationException::withMessages([
                'data.contingentSlots' => __('Contingent slots cannot exceed sanctioned count.'),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        $fields = [
            'designationId' => 'Designation',
            'sanctioned' => 'Sanctioned',
            'status' => 'Status',
        ];

        if ($this->requiresProject()) {
            $fields = ['projectId' => 'Project'] + $fields;
        }

        return $fields;
    }

    protected function afterSave(): void
    {
        /** @var HrmsSanctionedStrength $record */
        $record = $this->record;
        HrmsSanctionedStrengthPostSync::sync($record);
        HrmsRegularDeputationMirror::syncSanctionedStrength($record);
        HrmsPageAlert::success(__('Sanctioned strength updated successfully.'));
    }

    protected function getRedirectUrl(): ?string
    {
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) ($this->returnEmployeeTypeId ?? 0);
        }
        if ($typeId <= 0) {
            $typeId = (int) ($this->record?->employeeTypeId ?? 0);
        }

        return HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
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
        return View::make('filament.resources.hrms.sanctioned-strengths.partials.sanctioned-strength-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-sanctioned-strength-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Sanctioned Strengths';
        $singular = $resource::getModelLabel() ?? 'Sanctioned Strength';
        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (filled($this->record?->employeeTypeId)
                ? (int) $this->record->employeeTypeId
                : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null));
        $typeLabel = $typeId
            ? HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId)
            : null;

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'typeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'hubUrl' => $resource::getUrl('index'),
            'pageLabel' => __('Edit'),
            'listUrl' => HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId),
            'boxTitle' => $singular,
            'requiresProject' => $this->requiresProject(),
            'designationOptions' => $this->designationOptions(),
            'projectOptions' => $this->projectOptions(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function designationOptions(): array
    {
        $typeId = (int) ($this->returnEmployeeTypeId ?? $this->data['employeeTypeId'] ?? $this->record?->employeeTypeId ?? 0);
        if ($typeId <= 0) {
            return [];
        }

        if ($this->requiresProject()) {
            $projectId = filled($this->data['projectId'] ?? null) ? (int) $this->data['projectId'] : null;
            if ($projectId === null || $projectId <= 0) {
                return [];
            }

            return HrmsDesignation::selectOptionsForEmployeeType($typeId, $projectId);
        }

        return HrmsDesignation::selectOptionsForEmployeeType(
            $typeId,
            null,
            withoutProject: true,
        );
    }

    /**
     * @return array<string, string>
     */
    public function projectOptions(): array
    {
        if (! $this->requiresProject()) {
            return [];
        }

        return HrmsEmployeeTypeCatalog::isContractCode(
            HrmsSanctionedStrengthResource::resolveEmployeeTypeCode(
                $this->returnEmployeeTypeId ?? $this->data['employeeTypeId'] ?? null
            )
        )
            ? \App\Models\HrmsProject::query()->active()->orderBy('name')->pluck('name', 'id')->all()
            : [];
    }
}
