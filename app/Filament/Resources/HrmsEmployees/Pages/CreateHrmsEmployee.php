<?php

namespace App\Filament\Resources\HrmsEmployees\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class CreateHrmsEmployee extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use WithFileUploads;

    protected static string $resource = HrmsEmployeeResource::class;

    protected static bool $canCreateAnother = false;

    /** @var list<array<string, mixed>> */
    protected array $pendingDocuments = [];

    /** @var array<string, string> */
    public array $pendingDocumentTypes = [];

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $pendingDocumentFiles = [];

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.employees.create-hrms-employee';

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
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-employee-form']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingDocuments = $this->buildPendingDocumentsFromUploads();
        unset($data['pendingDocuments'], $data['projectId']);

        $data['profilePhoto'] = HrmsEmployeeDocumentStorage::storeProfilePhoto($data['profilePhoto'] ?? null);

        $data['status'] = 'active';
        $data['projectId'] = null;
        HrmsEmployeeDesignationOptions::resolvePickIntoData($data, $data['designationPick'] ?? null);

        $data = HrmsEmployeeOrgPlacement::normalizeForSave($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        HrmsEmployeeDocumentStorage::storePendingForEmployee($this->record, $this->pendingDocuments);
        $this->pendingDocuments = [];
        $this->pendingDocumentTypes = [];
        $this->pendingDocumentFiles = [];

        parent::afterCreate();
    }

    protected function beforeValidate(): void
    {
        $this->validatePendingDocuments();

        $placement = [
            'orgHeadId' => $this->data['orgHeadId'] ?? null,
            'orgWingId' => $this->data['orgWingId'] ?? null,
            'orgSectionId' => $this->data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $this->data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $this->data['orgSubSection2Id'] ?? null,
        ];
        $message = HrmsEmployeeRoleOrgPlacement::validatePlacement(
            $placement,
            $this->data['roleLevelCode'] ?? null,
        );
        if ($message) {
            $this->addError('orgWingId', $message);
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
            ->title(__('Employee created successfully.'))
            ->seconds(6);
    }

    public function addPendingDocument(): void
    {
        $key = 'doc_'.Str::lower(Str::random(8));
        $this->pendingDocumentTypes[$key] = '';
    }

    public function removePendingDocument(string $key): void
    {
        unset($this->pendingDocumentTypes[$key], $this->pendingDocumentFiles[$key]);
    }

    protected function validatePendingDocuments(): void
    {
        foreach ($this->pendingDocumentTypes as $key => $type) {
            $type = trim((string) $type);
            $file = $this->pendingDocumentFiles[$key] ?? null;

            if ($type === '' && $file === null) {
                continue;
            }

            if ($type === '') {
                $this->addError('pendingDocumentTypes.'.$key, __('Document type is required when a file is uploaded.'));

                continue;
            }

            if ($file === null) {
                $this->addError('pendingDocumentFiles.'.$key, __('Please choose a file for this document type.'));

                continue;
            }

            if (strlen($type) > 100) {
                $this->addError('pendingDocumentTypes.'.$key, __('Document type must not exceed 100 characters.'));
            }
        }
    }

    /**
     * @return list<array{documentType: string, file: TemporaryUploadedFile|null}>
     */
    protected function buildPendingDocumentsFromUploads(): array
    {
        $rows = [];

        foreach ($this->pendingDocumentTypes as $key => $type) {
            $type = trim((string) $type);
            $file = $this->pendingDocumentFiles[$key] ?? null;

            if ($type === '' && $file === null) {
                continue;
            }

            $rows[] = [
                'documentType' => $type,
                'file' => $file,
            ];
        }

        return $rows;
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
        return View::make('filament.resources.hrms.employees.partials.employee-create-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-employee-form-footer w-full',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? 'Employees';
        $singular = $resource::getModelLabel() ?? 'Employee';

        return [
            'sectionLabel' => $plural,
            'pageLabel' => 'Create '.$singular,
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => 'Create '.$singular,
            'backLabel' => 'Back to '.$plural,
        ];
    }
}
