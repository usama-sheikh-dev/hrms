<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPayScales\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Services\Hrms\HrmsRegularDeputationMirror;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class EditHrmsPayScale extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsPayScaleResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.pay-scales.edit-hrms-pay-scale';

    public ?string $returnEmployeeTypeId = null;

    /** Capture name before save so Deputation twin can be matched after rename. */
    protected ?string $payScaleNameBeforeSave = null;

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            \Filament\Actions\Action::make('activate')
                ->label('Active')
                ->modalHeading('Active')
                ->modalDescription('Mark this pay scale as active again?')
                ->modalSubmitActionLabel('Active')
                ->requiresConfirmation()
                ->visible(fn (): bool => HrmsPayScaleResource::canEnable($this->getRecord()))
                ->button()
                ->color('success')
                ->extraAttributes(['class' => $btnOutline.' !border-success/30 text-success hover:bg-success/5'])
                ->action(function (): void {
                    /** @var HrmsPayScale $record */
                    $record = $this->getRecord();
                    $record->status = 'active';
                    $record->save();
                    $this->data['status'] = 'active';
                    HrmsRegularDeputationMirror::syncPayScaleStatus($record);

                    HrmsPayScaleResource::flashActivateSuccess($record);
                    $this->redirect($this->getRedirectUrl());
                }),
            HrmsDeleteAction::make()
                ->label('Inactive')
                ->modalHeading('Inactive')
                ->modalSubmitActionLabel('Inactive')
                ->successNotification(null)
                ->after(function (): void {
                    /** @var HrmsPayScale $record */
                    $record = $this->getRecord();
                    HrmsRegularDeputationMirror::syncPayScaleStatus($record);
                    HrmsPayScaleResource::flashDeleteSuccess($record);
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

        /** @var HrmsPayScale $payScale */
        $payScale = $this->record;

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter');
        $resolvedTypeId = HrmsPayScaleResource::resolveEmployeeTypeId($requestedType);
        $resolvedTypeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId)
            ?? HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId(
                filled($payScale->employeeTypeId) ? (int) $payScale->employeeTypeId : null
            );
        $this->returnEmployeeTypeId = $resolvedTypeId !== null ? (string) $resolvedTypeId : null;

        $this->data['name'] = (string) $payScale->name;
        $this->data['employeeTypeId'] = filled($this->returnEmployeeTypeId)
            ? (string) $this->returnEmployeeTypeId
            : (filled($payScale->employeeTypeId) ? (string) $payScale->employeeTypeId : null);
        $this->data['status'] = in_array($payScale->status ?? '', ['active', 'inactive'], true)
            ? $payScale->status
            : 'active';

        if ($this->returnEmployeeTypeId === null && filled($this->data['employeeTypeId'] ?? null)) {
            $this->returnEmployeeTypeId = (string) $this->data['employeeTypeId'];
        }

        // Deputation rows are managed via Regular — redirect to Regular twin when possible.
        if (HrmsEmployeeTypeCatalog::isDeputationTypeId($payScale->employeeTypeId)) {
            $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();
            $regularTwinId = $regularTypeId !== null
                ? HrmsPayScale::idForEmployeeTypeAndName($regularTypeId, (string) $payScale->name)
                : null;
            if ($regularTwinId !== null) {
                $this->redirect(
                    HrmsPayScaleResource::getUrl('edit', ['record' => $regularTwinId])
                        .HrmsPayScaleResource::typeQueryString($regularTypeId),
                    navigate: true,
                );
            } else {
                $this->redirect(HrmsPayScaleResource::getUrl('index'), navigate: true);
            }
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = array_merge($this->data ?? [], $data);

        /** @var HrmsPayScale $record */
        $record = $this->record;
        $this->payScaleNameBeforeSave = (string) ($record->name ?? '');

        $typeId = filled($this->returnEmployeeTypeId)
            ? (int) $this->returnEmployeeTypeId
            : (int) ($record->employeeTypeId ?? 0);

        $parsed = HrmsPayScaleResource::normalizeAndValidateName(
            (string) ($data['name'] ?? ''),
            $typeId > 0 ? $typeId : null
        );
        $data['name'] = $parsed['name'];

        // Employment type is locked — never reassign on edit.
        $data['employeeTypeId'] = $typeId > 0 ? $typeId : (int) $record->employeeTypeId;
        $data['sortOrder'] = (int) ($record->sortOrder ?? 0);
        $data['status'] = in_array(($this->data['status'] ?? $data['status'] ?? ''), ['active', 'inactive'], true)
            ? (string) ($this->data['status'] ?? $data['status'])
            : ($record->status ?? 'active');

        $this->data['employeeTypeId'] = (string) $data['employeeTypeId'];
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
        $recordId = (int) ($this->record?->getKey() ?? 0);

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
                Rule::unique('hrms_pay_scales', 'name')
                    ->where(fn ($q) => $q->where('employeeTypeId', $typeId))
                    ->ignore($recordId),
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

    protected function afterSave(): void
    {
        /** @var HrmsPayScale $record */
        $record = $this->record;
        $name = (string) $record->name;

        HrmsRegularDeputationMirror::syncPayScale(
            $record,
            $this->payScaleNameBeforeSave !== $name ? $this->payScaleNameBeforeSave : null,
        );

        HrmsPageAlert::success(__('Pay scale updated successfully.'));

        // Keep designation snapshot in sync with the catalog label.
        HrmsDesignation::query()
            ->where('payScaleId', $record->id)
            ->where(function ($q) use ($name): void {
                $q->whereNull('payScaleGrade')
                    ->orWhere('payScaleGrade', '!=', $name);
            })
            ->update(['payScaleGrade' => $name]);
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

        return HrmsPayScaleResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null);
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
        return View::make('filament.resources.hrms.pay-scales.partials.pay-scale-edit-form-footer')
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
            'listUrl' => HrmsPayScaleResource::listUrlForEmployeeType($typeId),
            'boxTitle' => $singular,
            'namePlaceholder' => HrmsPayScaleResource::namePlaceholderForType($typeId),
            'nameFormatHint' => HrmsPayScaleResource::nameFormatHintForType($typeId),
        ];
    }
}
