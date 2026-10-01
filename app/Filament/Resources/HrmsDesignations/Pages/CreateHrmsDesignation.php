<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class CreateHrmsDesignation extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.designations.create-hrms-designation';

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
        $resolvedTypeId = HrmsDesignationResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId);
        $prefilledTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        $this->returnEmployeeTypeId = $prefilledTypeId;
        $this->data['employeeTypeId'] = $prefilledTypeId;
        $this->data['name'] = $this->data['name'] ?? '';
        $this->data['payScaleId'] = $this->data['payScaleId'] ?? null;
        $this->data['projectId'] = $this->data['projectId'] ?? null;
        $this->data['allowsTimeScale'] = false;
        $this->data['timeScaleBps'] = null;
        $this->data['timeScaleDate'] = null;
        $this->data['status'] = null;

        // Create must come from an employment-type list (card → list → create).
        if (! filled($this->returnEmployeeTypeId)) {
            $this->redirect(HrmsDesignationResource::getUrl('index'), navigate: true);

            return;
        }

        if (! $this->supportsTimeScale()) {
            $this->data['allowsTimeScale'] = false;
            $this->data['timeScaleBps'] = null;
            $this->data['timeScaleDate'] = null;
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Custom Blade binds to $this->data; Filament getState() has no field components.
        $data = array_merge($this->data ?? [], $data);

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
            $data['timeScaleDate'] = self::normalizeTimeScaleDate(
                $this->data['timeScaleDate'] ?? $data['timeScaleDate'] ?? null
            );
        } else {
            $data['timeScaleBps'] = null;
            $data['timeScaleDate'] = null;
        }
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : 'active';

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
            $this->data['timeScaleDate'] = self::normalizeTimeScaleDate($this->data['timeScaleDate'] ?? null);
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

    public static function normalizeTimeScaleDate(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return $value;
            }
        }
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

    protected function afterCreate(): void
    {
        /** @var HrmsDesignation $record */
        $record = $this->record;
        $typeId = (int) ($this->data['employeeTypeId'] ?? $this->returnEmployeeTypeId ?? 0);

        if ($typeId > 0) {
            $record->employeeTypes()->sync([$typeId]);
        }

        HrmsRegularDeputationMirror::syncDesignation($record);
        HrmsPageAlert::success(__('Designation created successfully.'));
    }

    protected function getRedirectUrl(): string
    {
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) ($this->returnEmployeeTypeId ?? 0);
        }

        return HrmsDesignationResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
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
        return View::make('filament.resources.hrms.designations.partials.designation-create-form-footer')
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
            'listUrl' => HrmsDesignationResource::listUrlForEmployeeType($typeId),
            'boxTitle' => $singular,
            'showTimeScale' => $this->supportsTimeScale(),
        ];
    }
}
