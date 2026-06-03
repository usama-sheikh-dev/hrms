<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDepartment;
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $name = trim((string) ($this->data['name'] ?? $data['name'] ?? ''));
        $data['name'] = $name;
        $data['departmentId'] = $this->resolveDepartmentIdFromDesignation($name);
        $level = $this->data['level'] ?? $data['level'] ?? null;
        $data['level'] = $level !== null && $level !== '' ? (string) $level : null;
        $data['status'] = 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.level' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function resolveDepartmentIdFromDesignation(string $designationTitle): int
    {
        $hqId = (int) HrmsDepartment::query()->where('code', 'HQ')->value('id');
        $pdId = (int) HrmsDepartment::query()->where('code', 'PD')->value('id');
        $afId = (int) HrmsDepartment::query()->where('code', 'AF')->value('id');
        $acId = (int) HrmsDepartment::query()->where('code', 'AC')->value('id');
        $scId = (int) HrmsDepartment::query()->where('code', 'SC')->value('id');

        if (! $hqId) {
            $hqId = (int) HrmsDepartment::query()->oldest('id')->value('id');
        }

        $t = strtolower($designationTitle);
        if ($t !== '') {
            if ($pdId && preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
                return $pdId;
            }
            if ($afId && preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
                return $afId;
            }
            if ($acId && preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
                return $acId;
            }
            if ($scId && preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
                return $scId;
            }
        }

        return $hqId;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Designation created successfully.'))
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
        return View::make('filament.resources.hrms.designations.partials.designation-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-designation-form-footer w-full',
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

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Create '.$singular,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
