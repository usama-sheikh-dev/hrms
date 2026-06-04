<?php

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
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

    public function mount(): void
    {
        parent::mount();

        $this->data['orgHeadId'] = HrmsOrganogram::headUnitId();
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = trim((string) ($this->data['name'] ?? $data['name'] ?? ''));
        $level = $this->data['level'] ?? $data['level'] ?? null;
        $data['level'] = $level !== null && $level !== '' ? (string) $level : null;
        $data['status'] = 'active';

        $data = HrmsDesignationPlacement::normalizeForSave($data);

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.name' => ['required', 'string', 'max:255'],
            'data.level' => ['nullable', 'string', 'max:50'],
            'data.roleLevelCode' => ['required', 'string', 'max:20'],
        ]);

        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];
        $roleCode = $this->data['roleLevelCode'] ?? null;

        $message = HrmsEmployeeRoleOrgPlacement::validatePlacement($placement, $roleCode);
        if ($message) {
            $this->addError('data.orgWingId', $message);

            return;
        }

        $name = trim((string) ($this->data['name'] ?? ''));
        if ($name !== '' && is_string($roleCode)
            && ! HrmsNavttcRoleLevels::designationTitleMatchesRole($name, $roleCode)) {
            $this->addError(
                'data.name',
                'Designation name should match the selected NAVTTC role (e.g. Assistant Director for AD).',
            );
        }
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
