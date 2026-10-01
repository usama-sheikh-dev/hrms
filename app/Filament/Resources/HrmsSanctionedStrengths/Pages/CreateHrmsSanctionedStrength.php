<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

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
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\ValidationException;

class CreateHrmsSanctionedStrength extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.create-hrms-sanctioned-strength';

    public ?string $returnEmployeeTypeId = null;

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter')
            ?? request()->query('employeeTypeId');
        $resolvedTypeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId);
        $prefilledTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        $this->returnEmployeeTypeId = $prefilledTypeId;
        $this->data['employeeTypeId'] = $prefilledTypeId;
        $this->data['projectId'] = $this->data['projectId'] ?? null;
        $this->data['designationId'] = $this->data['designationId'] ?? null;
        $this->data['sanctioned'] = $this->data['sanctioned'] ?? '';
        $this->data['contingentSlots'] = $this->data['contingentSlots'] ?? '0';
        $this->data['remarks'] = $this->data['remarks'] ?? '';
        $this->data['status'] = null;

        if (! filled($this->returnEmployeeTypeId)) {
            $this->redirect(HrmsSanctionedStrengthResource::getUrl('index'), navigate: true);
        }
    }

    public function updatedDataProjectId(): void
    {
        $this->data['designationId'] = null;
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
        return HrmsSanctionedStrengthResource::isContractType($this->returnEmployeeTypeId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = array_merge($this->data ?? [], $data);

        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (filled($data['employeeTypeId'] ?? null) ? (int) $data['employeeTypeId'] : 0);

        $data['employeeTypeId'] = $typeId > 0 ? $typeId : null;
        $data['projectId'] = $this->requiresProject() && filled($data['projectId'] ?? null)
            ? (int) $data['projectId']
            : null;
        $data['designationId'] = filled($data['designationId'] ?? null) ? (int) $data['designationId'] : null;
        $data['sanctioned'] = max(0, (int) ($data['sanctioned'] ?? 0));
        $data['contingentSlots'] = max(0, min((int) ($data['contingentSlots'] ?? 0), $data['sanctioned']));
        $data['remarks'] = filled($data['remarks'] ?? null) ? (string) $data['remarks'] : null;
        $data['sortOrder'] = $typeId > 0
            ? HrmsSanctionedStrengthPostSync::nextSortOrderForType($typeId)
            : 1;
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : 'active';

        $this->data['employeeTypeId'] = $typeId > 0 ? (string) $typeId : null;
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
            && HrmsSanctionedStrengthResource::uniquenessQuery($typeId, $designationId, $projectId)->exists()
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

    protected function afterCreate(): void
    {
        /** @var HrmsSanctionedStrength $record */
        $record = $this->record;
        HrmsSanctionedStrengthPostSync::sync($record);
        HrmsRegularDeputationMirror::syncSanctionedStrength($record);
        HrmsPageAlert::success(__('Sanctioned strength created successfully.'));
    }

    protected function getRedirectUrl(): string
    {
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) ($this->returnEmployeeTypeId ?? 0);
        }

        return HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
    }

    protected function getCreatedNotification(): ?Notification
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
        return View::make('filament.resources.hrms.sanctioned-strengths.partials.sanctioned-strength-create-form-footer')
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
            : (filled($this->data['employeeTypeId'] ?? null)
                ? (int) $this->data['employeeTypeId']
                : null);
        $typeLabel = $typeId
            ? HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId)
            : null;

        return [
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'typeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'hubUrl' => $resource::getUrl('index'),
            'pageLabel' => 'Create '.$singular,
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
        $typeId = (int) ($this->returnEmployeeTypeId ?? $this->data['employeeTypeId'] ?? 0);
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
            HrmsSanctionedStrengthResource::resolveEmployeeTypeCode($this->returnEmployeeTypeId)
        )
            ? \App\Models\HrmsProject::query()->active()->orderBy('name')->pluck('name', 'id')->all()
            : [];
    }
}
