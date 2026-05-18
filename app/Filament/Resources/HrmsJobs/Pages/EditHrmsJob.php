<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsDepartment;
use App\Models\HrmsJob;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsJob extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsJobResource::class;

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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['title'] = $this->data['title'] ?? $data['title'] ?? '';
        $data['departmentId'] = isset($this->data['departmentId']) ? (int) $this->data['departmentId'] : (int) ($data['departmentId'] ?? 0);
        $data['description'] = $this->data['description'] ?? $data['description'] ?? null;
        $data['requirements'] = $this->data['requirements'] ?? $data['requirements'] ?? null;
        $data['experienceLevel'] = $this->data['experienceLevel'] ?? $data['experienceLevel'] ?? null;
        $data['positionsCount'] = isset($this->data['positionsCount']) ? (int) $this->data['positionsCount'] : (int) ($data['positionsCount'] ?? 1);
        $data['status'] = $this->data['status'] ?? $data['status'] ?? 'draft';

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

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Job posting updated successfully.'))
            ->seconds(6);
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.jobs.partials.job-edit-form-footer')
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
            'pageLabel' => 'Edit '.$singular,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.$singular,
            'backLabel' => 'Back to '.$plural,
            'departments' => HrmsDepartment::query()->orderBy('name')->get(['id', 'name']),
            'jobStatuses' => HrmsJob::STATUSES,
        ];
    }
}
