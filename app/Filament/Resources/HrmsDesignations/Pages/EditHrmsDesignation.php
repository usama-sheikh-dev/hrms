<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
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

    public ?string $returnEmployeeTypeId = null;

    /** Capture name before save so Deputation twin can be matched after rename. */
    protected ?string $designationNameBeforeSave = null;

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            \Filament\Actions\Action::make('activate')
                ->label('Active')
                ->modalHeading('Active')
                ->modalDescription('Mark this designation as active again?')
                ->modalSubmitActionLabel('Active')
                ->requiresConfirmation()
                ->visible(fn (): bool => HrmsDesignationResource::canEnable($this->getRecord()))
                ->button()
                ->color('success')
                ->extraAttributes(['class' => $btnOutline.' !border-success/30 text-success hover:bg-success/5'])
                ->action(function (): void {
                    /** @var HrmsDesignation $record */
                    $record = $this->getRecord();
                    $record->status = 'active';
                    $record->save();
                    $this->data['status'] = 'active';
                    HrmsRegularDeputationMirror::syncDesignationStatus($record);

                    HrmsDesignationResource::flashActivateSuccess($record);
                    $this->redirect($this->getRedirectUrl());
                }),
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    /** @var HrmsDesignation $record */
                    $record = $this->getRecord();
                    HrmsRegularDeputationMirror::syncDesignationStatus($record);
                    HrmsDesignationResource::flashDeleteSuccess($record);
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

        /** @var HrmsDesignation $designation */
        $designation = $this->record->load('employeeTypes');

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        $resolvedTypeId = HrmsDesignationResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId)
            ?? HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId(
                HrmsDesignationResource::employeeTypeIdForDesignation($designation)
            );
        $this->returnEmployeeTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        $this->data['name'] = (string) $designation->name;
        $this->data['payScaleId'] = filled($designation->payScaleId)
            ? (string) $designation->payScaleId
            : null;
        $this->data['projectId'] = filled($designation->projectId)
            ? (string) $designation->projectId
            : null;
        $this->data['employeeTypeId'] = filled($this->returnEmployeeTypeId)
            ? (string) $this->returnEmployeeTypeId
            : (filled($designation->employeeTypeId)
                ? (string) $designation->employeeTypeId
                : ($designation->employeeTypes->first()?->id
                    ? (string) $designation->employeeTypes->first()->id
                    : null));
        $this->data['status'] = in_array($designation->status ?? '', ['active', 'inactive'], true)
            ? $designation->status
            : 'active';

        if ($this->returnEmployeeTypeId === null && filled($this->data['employeeTypeId'] ?? null)) {
            $this->returnEmployeeTypeId = (string) $this->data['employeeTypeId'];
        }

        if (! $this->requiresProject()) {
            $this->data['projectId'] = null;
        }

        if (! filled($this->data['payScaleId']) && filled($designation->payScaleGrade)) {
            $this->data['payScaleId'] = HrmsPayScale::idForEmployeeTypeAndName(
                $this->data['employeeTypeId'] ?? null,
                (string) $designation->payScaleGrade,
            );
            $this->data['payScaleId'] = $this->data['payScaleId']
                ? (string) $this->data['payScaleId']
                : null;
        }

        if ($this->supportsTimeScale()) {
            $this->data['allowsTimeScale'] = (bool) $designation->allowsTimeScale;
            $this->data['timeScaleBps'] = $this->data['allowsTimeScale'] && $designation->timeScaleBps !== null
                ? (string) $designation->timeScaleBps
                : null;
            $this->data['timeScaleDate'] = $this->data['allowsTimeScale']
                ? $designation->timeScaleDate?->format('d-m-Y')
                : null;
        } else {
            $this->data['allowsTimeScale'] = false;
            $this->data['timeScaleBps'] = null;
            $this->data['timeScaleDate'] = null;
        }

        // Deputation rows are managed via Regular — redirect to Regular twin when possible.
        if (HrmsEmployeeTypeCatalog::isDeputationTypeId(
            HrmsDesignationResource::employeeTypeIdForDesignation($designation)
        )) {
            $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();
            $regularTwin = null;
            if ($regularTypeId !== null) {
                $regularTwin = HrmsDesignation::query()
                    ->where(function ($q) use ($regularTypeId): void {
                        $q->where('employeeTypeId', $regularTypeId)
                            ->orWhereHas(
                                'employeeTypes',
                                fn ($rel) => $rel->where('hrms_employee_types.id', $regularTypeId),
                            );
                    })
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $designation->name))])
                    ->when(
                        filled($designation->projectId),
                        fn ($q) => $q->where('projectId', (int) $designation->projectId),
                        fn ($q) => $q->whereNull('projectId'),
                    )
                    ->orderBy('id')
                    ->first();
            }

            if ($regularTwin !== null) {
                $this->redirect(
                    HrmsDesignationResource::getUrl('edit', ['record' => $regularTwin])
                        .HrmsDesignationResource::typeQueryString($regularTypeId),
                    navigate: true,
                );
            } else {
                $this->redirect(HrmsDesignationResource::getUrl('index'), navigate: true);
            }
        }
    }

    public function supportsTimeScale(): bool
    {
        return HrmsEmployeeTypeCatalog::employeeTypeIdSupportsDesignationTimeScale(
            $this->returnEmployeeTypeId ?? ($this->data['employeeTypeId'] ?? null)
        );
    }

    public function requiresProject(): bool
    {
        $typeId = (int) ($this->returnEmployeeTypeId ?? ($this->data['employeeTypeId'] ?? 0));
        if ($typeId <= 0) {
            return false;
        }

        $code = HrmsEmployeeType::query()->whereKey($typeId)->value('code');

        return HrmsEmployeeTypeCatalog::isContractCode(is_string($code) ? $code : null);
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
        if (! $this->supportsTimeScale()) {
            $this->data['allowsTimeScale'] = false;
            $this->data['timeScaleBps'] = null;
            $this->data['timeScaleDate'] = null;

            return;
        }

        $enabled = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->data['allowsTimeScale'] = $enabled;

        if (! $enabled) {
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

        /** @var HrmsDesignation $record */
        $record = $this->record;
        $this->designationNameBeforeSave = (string) ($record->name ?? '');

        $data['name'] = trim((string) ($data['name'] ?? ''));
        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (filled($data['employeeTypeId'] ?? null) ? (int) $data['employeeTypeId'] : null);
        $payScaleId = filled($this->data['payScaleId'] ?? $data['payScaleId'] ?? null)
            ? (int) ($this->data['payScaleId'] ?? $data['payScaleId'])
            : null;
        $data['payScaleId'] = $payScaleId;
        $data['payScaleGrade'] = $payScaleId
            ? (HrmsPayScale::query()->whereKey($payScaleId)->value('name') ?: null)
            : null;
        $allowsTimeScale = $this->supportsTimeScale()
            && filter_var($this->data['allowsTimeScale'] ?? $data['allowsTimeScale'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['allowsTimeScale'] = $allowsTimeScale;
        if ($allowsTimeScale) {
            $bps = $this->data['timeScaleBps'] ?? $data['timeScaleBps'] ?? null;
            $data['timeScaleBps'] = filled($bps) ? (int) $bps : null;
            $data['timeScaleDate'] = CreateHrmsDesignation::normalizeTimeScaleDate(
                $this->data['timeScaleDate'] ?? $data['timeScaleDate'] ?? null
            );
        } else {
            $data['timeScaleBps'] = null;
            $data['timeScaleDate'] = null;
        }

        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : ($this->record->status ?? 'active');

        $data['employeeTypeId'] = $typeId;
        $this->data['employeeTypeId'] = $typeId ? (string) $typeId : null;
        $this->data['payScaleId'] = $payScaleId ? (string) $payScaleId : null;

        if ($this->requiresProject()) {
            $projectId = filled($this->data['projectId'] ?? $data['projectId'] ?? null)
                ? (int) ($this->data['projectId'] ?? $data['projectId'])
                : null;
            $data['projectId'] = $projectId;
            $this->data['projectId'] = $projectId ? (string) $projectId : null;
        } else {
            $data['projectId'] = null;
            $this->data['projectId'] = null;
        }

        return $data;
    }

    protected function beforeValidate(): void
    {
        if (filled($this->returnEmployeeTypeId) && ! filled($this->data['employeeTypeId'] ?? null)) {
            $this->data['employeeTypeId'] = (string) $this->returnEmployeeTypeId;
        }

        $typeId = (int) ($this->data['employeeTypeId'] ?? $this->returnEmployeeTypeId ?? 0);

        $allowsTimeScale = $this->supportsTimeScale()
            && filter_var($this->data['allowsTimeScale'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->data['allowsTimeScale'] = $allowsTimeScale;

        if ($allowsTimeScale) {
            $this->data['timeScaleDate'] = CreateHrmsDesignation::normalizeTimeScaleDate($this->data['timeScaleDate'] ?? null);
        } else {
            $this->data['timeScaleBps'] = null;
            $this->data['timeScaleDate'] = null;
        }

        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'data.projectId' => [
                $this->requiresProject() ? 'required' : 'nullable',
                'integer',
                'exists:hrms_projects,id',
            ],
            'data.payScaleId' => [
                'required',
                'integer',
                'exists:hrms_pay_scales,id',
                function (string $attribute, mixed $value, \Closure $fail) use ($typeId): void {
                    if ($typeId <= 0 || ! filled($value)) {
                        return;
                    }
                    $ok = HrmsPayScale::query()
                        ->whereKey((int) $value)
                        ->where('employeeTypeId', $typeId)
                        ->where('status', 'active')
                        ->exists();
                    if (! $ok) {
                        $fail(__('Selected pay scale does not belong to this employment type.'));
                    }
                },
            ],
            'data.status' => ['required', 'in:active,inactive'],
            'data.allowsTimeScale' => ['nullable', 'boolean'],
            'data.timeScaleBps' => [
                $allowsTimeScale ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:22',
            ],
            'data.timeScaleDate' => [
                $allowsTimeScale ? 'required' : 'nullable',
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
            'name' => 'Designation name',
            'payScaleId' => 'Pay Scale Grade',
            'status' => 'Status',
        ];

        if ($this->requiresProject()) {
            $fields = ['projectId' => 'Project'] + $fields;
        }

        if ($this->supportsTimeScale()) {
            $fields['timeScaleBps'] = 'Time Scale BPS';
            $fields['timeScaleDate'] = 'Date of Time Scale';
        }

        return $fields;
    }

    protected function afterSave(): void
    {
        /** @var HrmsDesignation $record */
        $record = $this->record;
        $typeId = (int) ($this->data['employeeTypeId'] ?? $this->returnEmployeeTypeId ?? 0);

        if ($typeId > 0) {
            $record->employeeTypes()->sync([$typeId]);
        }

        $name = trim((string) $record->name);
        HrmsRegularDeputationMirror::syncDesignation(
            $record,
            $this->designationNameBeforeSave !== $name ? $this->designationNameBeforeSave : null,
        );

        HrmsPageAlert::success(__('Designation updated successfully.'));
    }

    protected function getRedirectUrl(): ?string
    {
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) ($this->returnEmployeeTypeId ?? 0);
        }
        if ($typeId <= 0) {
            $typeId = (int) (HrmsDesignationResource::employeeTypeIdForDesignation($this->record) ?? 0);
        }

        return HrmsDesignationResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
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
        $singular = $resource::getModelLabel() ?? 'Designation';
        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (HrmsDesignationResource::employeeTypeIdForDesignation($this->record)
                ?? (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null));
        $typeLabel = $typeId
            ? HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId)
            : null;

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'typeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'hubUrl' => $resource::getUrl('index'),
            'pageLabel' => __('Edit'),
            'listUrl' => HrmsDesignationResource::listUrlForEmployeeType($typeId),
            'boxTitle' => $singular,
            'showTimeScale' => $this->supportsTimeScale(),
        ];
    }
}
