<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAppointmentTypes\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsAppointmentTypes\HrmsAppointmentTypeResource;
use App\Filament\Resources\HrmsAppointmentTypes\Schemas\HrmsAppointmentTypeForm;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAppointmentTypeCatalog;
use App\Support\HrmsEmployeeAppointmentTerms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CreateHrmsAppointmentType extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsAppointmentTypeResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)
            ->columns(1);
    }

    public function form(Schema $schema): Schema
    {
        return HrmsAppointmentTypeForm::configure($schema, isCreate: true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data = self::normalizeDurationFields($this->mutateFormDataBeforeCreate($data));

        return HrmsEmployeeType::query()->updateOrCreate(
            ['code' => $data['code']],
            $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $category = (string) ($data['appointmentCategory'] ?? '');
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['category'] = $category;
        $data['status'] = 'active';
        $data['code'] = HrmsAppointmentTypeCatalog::resolveCodeForName($data['name'], $category);

        $definition = HrmsAppointmentTypeCatalog::definitionForCode($data['code']);
        if ($definition !== null && blank($data['sortOrder'] ?? null)) {
            $data['sortOrder'] = $definition['sortOrder'];
        } elseif (blank($data['sortOrder'] ?? null)) {
            $data['sortOrder'] = (int) HrmsEmployeeType::query()->max('sortOrder') + 1;
        }

        unset($data['appointmentCategory']);

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.appointmentCategory' => [
                'required',
                'string',
                Rule::in(array_keys(HrmsAppointmentTypeCatalog::categoryOptions())),
            ],
            'data.name' => ['required', 'string', 'max:100'],
            'data.calculationBasis' => ['required', 'string'],
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Appointment type saved successfully.'))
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
        return View::make('filament.resources.hrms.appointment-types.partials.appointment-type-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-appointment-type-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Appointment types';
        $singular = $resource::getModelLabel() ?? 'Appointment type';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeDurationFields(array $data): array
    {
        if (($data['calculationBasis'] ?? null) === HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE) {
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
