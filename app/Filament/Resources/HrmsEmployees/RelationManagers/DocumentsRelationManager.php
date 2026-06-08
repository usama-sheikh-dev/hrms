<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\RelationManagers;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use App\Models\HrmsEmployeeDocument;
use App\Support\Hrms;
use App\Support\HrmsEmployeeDocumentStorage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;

class DocumentsRelationManager extends RelationManager
{
    use WithFileUploads;

    private const MODAL_SUBMIT_BTN = 'ti-btn ti-btn-primary !border-0 btn-wave waves-effect waves-light inline-flex items-center justify-center';

    private const MODAL_CANCEL_BTN = 'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center';

    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Hrms::can(Auth::user(), 'HRMS_EMPLOYEES', 'read');
    }

    protected function getCreateAuthorizationResponse(): Response
    {
        return $this->hrmsEmployeeAbilityResponse('update');
    }

    protected function getEditAuthorizationResponse(Model $record): Response
    {
        return $this->hrmsEmployeeAbilityResponse('update');
    }

    protected function getDeleteAuthorizationResponse(Model $record): Response
    {
        return $this->hrmsEmployeeAbilityResponse('delete');
    }

    protected function getDeleteAnyAuthorizationResponse(): Response
    {
        return $this->hrmsEmployeeAbilityResponse('delete');
    }

    private function hrmsEmployeeAbilityResponse(string $operation): Response
    {
        return Hrms::can(Auth::user(), 'HRMS_EMPLOYEES', $operation)
            ? Response::allow()
            : Response::deny();
    }

    public function isReadOnly(): bool
    {
        if (! (bool) $this->ownerRecord->getAttribute('isActive')) {
            return true;
        }

        return parent::isReadOnly();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('documentType')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('e.g. CNIC, Contract, Certificate'),
                TextInput::make('existingFilePath')
                    ->hidden()
                    ->dehydrated(false),
                TextInput::make('existingFileName')
                    ->hidden()
                    ->dehydrated(false),
                View::make('filament.resources.hrms.employees.partials.employee-document-file-upload')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('documentType')
            ->columns([
                TextColumn::make('documentType')
                    ->searchable(),
                TextColumn::make('fileName')
                    ->searchable(),
                TextColumn::make('createdAt')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Upload document')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->button()
                    ->color('primary')
                    ->createAnother(false)
                    ->stickyModalFooter()
                    ->modalHeading('Upload employee document')
                    ->modalSubmitActionLabel('Save document')
                    ->modalSubmitAction(fn (Action $action): Action => $action
                        ->button()
                        ->color('primary')
                        ->extraAttributes(['class' => self::MODAL_SUBMIT_BTN], merge: true))
                    ->modalCancelAction(fn (Action $action): Action => $action
                        ->button()
                        ->color('gray')
                        ->extraAttributes(['class' => self::MODAL_CANCEL_BTN], merge: true))
                    ->extraAttributes([
                        'class' => 'hrms-doc-upload-btn',
                    ])
                    ->mutateDataUsing(function (array $data): array {
                        $upload = HrmsEmployeeDocumentStorage::resolveUploadedFile($data['document_file'] ?? null);
                        if ($upload === null) {
                            throw ValidationException::withMessages([
                                'data.document_file' => __('Please choose a file for this document.'),
                            ]);
                        }

                        HrmsEmployeeDocumentStorage::validateUpload($upload);
                        unset($data['document_file'], $data['existingFilePath'], $data['existingFileName']);

                        $dir = 'hrms/employees/'.$this->ownerRecord->getKey().'/documents';
                        $data['filePath'] = $upload->store($dir, 'public');
                        $data['fileName'] = $upload->getClientOriginalName();

                        $data['uploadedBy'] = Auth::user()?->getAttribute('loginId');

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Replace file')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->button()
                    ->color('gray')
                    ->stickyModalFooter()
                    ->modalHeading('Update document')
                    ->modalSubmitActionLabel('Save changes')
                    ->modalSubmitAction(fn (Action $action): Action => $action
                        ->button()
                        ->color('primary')
                        ->extraAttributes(['class' => self::MODAL_SUBMIT_BTN], merge: true))
                    ->modalCancelAction(fn (Action $action): Action => $action
                        ->button()
                        ->color('gray')
                        ->extraAttributes(['class' => self::MODAL_CANCEL_BTN], merge: true))
                    ->fillForm(fn (HrmsEmployeeDocument $record): array => [
                        'documentType' => $record->documentType,
                        'existingFilePath' => $record->filePath,
                        'existingFileName' => $record->fileName,
                    ])
                    ->mutateDataUsing(function (array $data, EditAction $action): array {
                        $record = $action->getRecord();
                        if (! $record instanceof HrmsEmployeeDocument) {
                            return $data;
                        }

                        $upload = HrmsEmployeeDocumentStorage::resolveUploadedFile($data['document_file'] ?? null);
                        unset($data['document_file'], $data['existingFilePath'], $data['existingFileName']);

                        if ($upload !== null) {
                            HrmsEmployeeDocumentStorage::validateUpload($upload);
                            if ($record->filePath && Storage::disk('public')->exists($record->filePath)) {
                                Storage::disk('public')->delete($record->filePath);
                            }
                            $dir = 'hrms/employees/'.$this->ownerRecord->getKey().'/documents';
                            $data['filePath'] = $upload->store($dir, 'public');
                            $data['fileName'] = $upload->getClientOriginalName();
                        }

                        return $data;
                    }),
                HrmsDeleteAction::make()
                    ->after(function (HrmsEmployeeDocument $record): void {
                        if ($record->filePath && Storage::disk('public')->exists($record->filePath)) {
                            Storage::disk('public')->delete($record->filePath);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make(),
                ]),
            ]);
    }
}
