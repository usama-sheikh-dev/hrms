<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsShortTermProjects\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPositionProjects\Schemas\HrmsPositionProjectForm;
use App\Filament\Resources\HrmsShortTermProjects\HrmsShortTermProjectResource;
use App\Models\HrmsPositionProject;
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
        return HrmsPositionProjectForm::configure(
            $schema,
            isCreate: true,
            category: HrmsPositionProject::CATEGORY_SHORT_TERM,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = trim((string) ($data['code'] ?? ''));
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['category'] = HrmsPositionProject::CATEGORY_SHORT_TERM;
        $data['status'] = 'active';

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.code' => ['required', 'string', 'max:80', Rule::unique('hrms_position_projects', 'code')],
            'data.name' => ['required', 'string', 'max:255'],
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
            ->title(__('Short Term project saved successfully.'))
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
        return View::make('filament.resources.hrms.position-projects.partials.position-project-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-position-project-form-footer w-full',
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
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
        ];
    }
}
