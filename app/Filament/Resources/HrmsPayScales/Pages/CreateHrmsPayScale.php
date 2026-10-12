<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPayScales\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsPayScale extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsPayScaleResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.pay-scales.create-hrms-pay-scale';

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
        $resolvedTypeId = HrmsPayScaleResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId);
        $prefilledTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        $this->returnEmployeeTypeId = $prefilledTypeId;
        $this->data['employeeTypeId'] = $prefilledTypeId;
        $this->data['name'] = $this->data['name'] ?? '';
        $this->data['status'] = null;

        if (! filled($this->returnEmployeeTypeId)) {
            $this->redirect(HrmsPayScaleResource::getUrl('index'), navigate: true);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.pay-scales.pay-scale-form-fields'),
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
        return array_merge(parent::getPageClasses(), ['hrms-pay-scale-form']);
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

        $parsed = HrmsPayScaleResource::normalizeAndValidateName(
            (string) ($data['name'] ?? ''),
            $typeId > 0 ? $typeId : null
        );
        $data['name'] = $parsed['name'];

        $data['employeeTypeId'] = $typeId > 0 ? $typeId : null;
        $data['sortOrder'] = $typeId > 0
            ? (int) (HrmsPayScale::query()->where('employeeTypeId', $typeId)->max('sortOrder') ?? 0) + 1
            : 1;
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : 'active';

        $this->data['employeeTypeId'] = $typeId > 0 ? (string) $typeId : null;
        $this->data['name'] = $data['name'];
        $this->data['status'] = $data['status'];

        return $data;
    }

    protected function beforeValidate(): void
    {
        if (filled($this->returnEmployeeTypeId) && ! filled($this->data['employeeTypeId'] ?? null)) {
            $this->data['employeeTypeId'] = (string) $this->returnEmployeeTypeId;
        }

        $typeId = (int) ($this->data['employeeTypeId'] ?? $this->returnEmployeeTypeId ?? 0);

        $parsed = HrmsPayScaleResource::normalizeAndValidateName(
            (string) ($this->data['name'] ?? ''),
            $typeId > 0 ? $typeId : null
        );
        $this->data['name'] = $parsed['name'];

        $this->validate([
            'data.name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('hrms_pay_scales', 'name')->where(
                    fn ($q) => $q->where('employeeTypeId', $typeId)
                ),
            ],
            'data.employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'data.status' => ['required', 'in:active,inactive'],
        ], [
            'data.name.unique' => __('This pay scale grade already exists for this employment type.'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'name' => 'Pay Scale Grade',
            'status' => 'Status',
        ];
    }

    protected function afterCreate(): void
    {
        /** @var HrmsPayScale $record */
        $record = $this->record;
        HrmsRegularDeputationMirror::syncPayScale($record);
        HrmsPageAlert::success(__('Pay scale created successfully.'));
    }

    protected function getRedirectUrl(): string
    {
        $typeId = (int) ($this->data['employeeTypeId'] ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) ($this->returnEmployeeTypeId ?? 0);
        }

        return HrmsPayScaleResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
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
        return View::make('filament.resources.hrms.pay-scales.partials.pay-scale-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-pay-scale-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Pay Scales';
        $singular = $resource::getModelLabel() ?? 'Pay Scale';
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
            'listUrl' => HrmsPayScaleResource::listUrlForEmployeeType($typeId),
            'boxTitle' => $singular,
            'namePlaceholder' => HrmsPayScaleResource::namePlaceholderForType($typeId),
            'nameFormatHint' => HrmsPayScaleResource::nameFormatHintForType($typeId),
        ];
    }
}
