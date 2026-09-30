<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsShortTermProjects\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsShortTermProjects\HrmsShortTermProjectResource;
use App\Models\HrmsProject;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CreateHrmsShortTermProject extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsShortTermProjectResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.position-projects.create-hrms-position-project';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['code'] = filled($this->data['code'] ?? null)
            ? (string) $this->data['code']
            : \App\Services\HrmsCodeGenerator::next('PROJ', 'hrms_projects', 'code');
        $this->data['name'] = $this->data['name'] ?? '';
        $this->data['status'] = $this->data['status'] ?? 'active';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.position-projects.position-project-form-fields'),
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
        return array_merge(parent::getPageClasses(), ['hrms-position-project-form']);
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
        $data['code'] = \App\Services\HrmsCodeGenerator::nextOrKeep(
            (string) ($data['code'] ?? ''),
            'PROJ',
            'hrms_projects',
            'code',
        );
        $data['category'] = HrmsProject::CATEGORY_SHORT_TERM;
        $data['status'] = 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        if (! filled($this->data['code'] ?? null)) {
            $this->data['code'] = \App\Services\HrmsCodeGenerator::next('PROJ', 'hrms_projects', 'code');
        }

        $this->validate([
            'data.code' => ['required', 'string', 'max:80', Rule::unique('hrms_projects', 'code')],
            'data.name' => ['required', 'string', 'max:255'],
        ]);
    }

    /**
     * Required fields for Alpine "Missing:" line (employee create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'name' => 'Name',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        HrmsPageAlert::success(__('Short Term project saved successfully.'));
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
        return View::make('filament.resources.hrms.position-projects.partials.position-project-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-position-project-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Short Term projects';
        $singular = $resource::getModelLabel() ?? 'Short Term project';

        return [
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'projectSectionTitle' => $singular,
        ];
    }
}
