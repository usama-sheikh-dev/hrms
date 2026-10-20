<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\Concerns\ManagesHrmsJobForm;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsJob;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class EditHrmsJob extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsJobForm;

    protected static string $resource = HrmsJobResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.jobs.edit-hrms-job';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var HrmsJob $job */
        $job = $this->record;
        $this->data = array_merge($this->data ?? [], [
            'jobCode' => $job->jobCode,
            'title' => $job->title,
            'bps' => $job->bps,
            'positionsCount' => $job->positionsCount,
            'closesAt' => $job->closesAt?->format('d-m-Y'),
            'location' => $job->location,
            'appointmentModeId' => $job->appointmentModeId,
            'experienceLevelId' => $job->experienceLevelId,
            'minimumExperienceYears' => $job->minimumExperienceYears,
            'summary' => $job->summary ?? $job->description,
            'responsibilities' => $job->responsibilities,
            'requirements' => $job->requirements,
            'qualifications' => $job->qualifications,
            'preferredSkills' => $job->preferredSkills,
            'benefits' => $job->benefits,
            'applicationEmail' => $job->applicationEmail,
            'publishChannelJobPortal' => $job->publishChannelJobPortal,
            'publishChannelNavttc' => $job->publishChannelNavttc,
            'publishChannelMedia' => $job->publishChannelMedia,
        ]);
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as employee / org-unit create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.jobs.job-form-fields'),
            ])
            ->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-job-form-page']);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public function saveDraft(): void
    {
        $this->validateJobForm(false);
        $data = $this->finalizeJobAttributes($this->collectJobFormData('draft'), false);
        /** @var HrmsJob $job */
        $job = $this->record;
        $job->update($data);

        HrmsPageAlert::success(__('Job posting saved as draft.'));

        $this->redirect(static::getResource()::getUrl('view', ['record' => $job]));
    }

    public function publishJob(): void
    {
        $this->validateJobForm(true);
        $data = $this->finalizeJobAttributes($this->collectJobFormData('open'), true);
        /** @var HrmsJob $job */
        $job = $this->record;
        $job->update($data);

        HrmsPageAlert::success(__('Job posting published successfully.'));

        $this->redirect(static::getResource()::getUrl('view', ['record' => $job]));
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.jobs.partials.job-form-actions-spacer')
            ->extraAttributes(['class' => 'fi-hrms-job-form-footer hidden']);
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
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Edit '.$singular,
            'jobStatuses' => HrmsJob::FORM_STATUSES,
        ];
    }
}
