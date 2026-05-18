<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsJob;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class CreateHrmsJob extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsJobResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function mount(): void
    {
        parent::mount();
        $this->data['positionsCount'] = $this->data['positionsCount'] ?? 1;
        $this->data['status'] = $this->data['status'] ?? 'draft';
        $this->data['title'] = $this->data['title'] ?? '';
        $this->data['departmentId'] = $this->data['departmentId'] ?? '';
        $this->data['description'] = $this->data['description'] ?? '';
        $this->data['requirements'] = $this->data['requirements'] ?? '';
        $this->data['experienceLevel'] = $this->data['experienceLevel'] ?? '';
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
        $data['title'] = $this->data['title'] ?? $data['title'] ?? '';
        $data['departmentId'] = isset($this->data['departmentId']) ? (int) $this->data['departmentId'] : (int) ($data['departmentId'] ?? 0);
        $data['description'] = $this->data['description'] ?? $data['description'] ?? null;
        $data['requirements'] = $this->data['requirements'] ?? $data['requirements'] ?? null;
        $data['experienceLevel'] = $this->data['experienceLevel'] ?? $data['experienceLevel'] ?? null;
        $data['positionsCount'] = isset($this->data['positionsCount']) ? (int) $this->data['positionsCount'] : (int) ($data['positionsCount'] ?? 1);
        $data['status'] = $this->data['status'] ?? $data['status'] ?? 'draft';
        $data['postedBy'] = (int) auth()->id();

        return $data;
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.title' => ['required', 'string', 'max:150'],
            'data.departmentId' => ['required', 'integer', 'exists:hrms_departments,id'],
            'data.description' => ['nullable', 'string'],
            'data.requirements' => ['nullable', 'string'],
            'data.experienceLevel' => ['nullable', 'string', 'max:50'],
            'data.positionsCount' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'data.status' => ['nullable', 'in:'.implode(',', HrmsJob::STATUSES)],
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
            ->title(__('Job posting created successfully.'))
            ->seconds(6);
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.jobs.partials.job-create-form-footer')
            ->extraAttributes(['class' => 'fi-hrms-job-form-footer w-full']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Job postings';
        $singular = $resource::getModelLabel() ?? 'Job posting';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Create '.$singular,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
            'departments' => HrmsDepartment::query()->orderBy('name')->get(['id', 'name']),
            'jobStatuses' => HrmsJob::STATUSES,
        ];
    }
}
