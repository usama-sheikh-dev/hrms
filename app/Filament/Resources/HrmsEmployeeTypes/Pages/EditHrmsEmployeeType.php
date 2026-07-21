<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployeeTypes\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployeeTypes\HrmsEmployeeTypeResource;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeCodes;
use App\Support\HrmsEmployeeTypeTerms;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsEmployeeType extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsEmployeeTypeResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    protected function getHeaderActions(): array
    {
        $btnOutline = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

        return [
            HrmsDeleteAction::make()
                ->label('Mark as inactive')
                ->modalHeading('Mark Employee type as inactive')
                ->modalDescription('The type will be hidden from employee forms. Existing employee records keep their stored type.')
                ->modalSubmitActionLabel('Mark as inactive')
                ->successNotification(
                    fn (DeleteAction $action): Notification => HrmsEmployeeTypeResource::deleteSuccessNotification($action->getRecord())
                )
                ->visible(fn (): bool => static::getResource()::canDisable($this->getRecord()))
                ->button()
                ->color('danger')
                ->extraAttributes(['class' => $btnOutline.' !border-danger/30 text-danger hover:bg-danger/5']),
        ];
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['status'] = $this->record->status ?? 'active';

        if (blank($data['code'] ?? null)) {
            $data['code'] = HrmsEmployeeTypeCodes::fromName(
                $data['name'],
                $this->record instanceof HrmsEmployeeType ? (int) $this->record->getKey() : null,
            );
        } else {
            $data['code'] = strtolower(trim((string) $data['code']));
        }

        return self::normalizeDurationFields($data);
    }

    protected function beforeValidate(): void
    {
        $recordId = $this->record instanceof HrmsEmployeeType ? (int) $this->record->getKey() : null;

        $this->validate([
            'data.name' => ['required', 'string', 'max:100'],
            'data.code' => ['nullable', 'string', 'max:30', 'alpha_dash', 'unique:hrms_employee_types,code,'.$recordId],
            'data.calculationBasis' => ['required', 'string'],
        ]);
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Employee type updated successfully.'))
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
        return View::make('filament.resources.hrms.employee-types.partials.employee-type-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-employee-type-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employee types';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.($resource::getModelLabel() ?? 'Employee type'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeDurationFields(array $data): array
    {
        if (($data['calculationBasis'] ?? null) === HrmsEmployeeTypeTerms::BASIS_DOB_RETIREMENT_AGE) {
            $data['durationYears'] = null;
            $data['durationMonths'] = null;
            $data['durationDays'] = null;
            $data['isExtendable'] = false;
            $data['maxExtensionYears'] = null;
        } else {
            $data['retirementAgeYears'] = null;
        }

        if (! ($data['isExtendable'] ?? false)) {
            $data['maxExtensionYears'] = null;
        }

        return $data;
    }
}
