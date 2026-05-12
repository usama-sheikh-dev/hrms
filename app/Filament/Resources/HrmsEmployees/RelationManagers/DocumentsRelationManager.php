<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\RelationManagers;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use App\Models\HrmsEmployeeDocument;
use App\Support\Hrms;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class DocumentsRelationManager extends RelationManager
{
    private const MODAL_SUBMIT_BTN = 'ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5';

    private const MODAL_CANCEL_BTN = 'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm';

    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    /** @var list<string> */
    private const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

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
        if (! (bool) $this->ownerRecord->getAttribute('is_active')) {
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
                TextInput::make('document_type')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('e.g. CNIC, Contract, Certificate'),
                FileUpload::make('document_file')
                    ->label('File')
                    ->required(fn (string $operation): bool => str_contains($operation, 'create'))
                    ->acceptedFileTypes(self::ALLOWED_MIMES)
                    ->maxSize(5120)
                    ->disk('public')
                    ->storeFiles(false)
                    ->helperText('PDF, JPG, or PNG only — maximum 5 MB (enforced on upload).'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document_type')
            ->columns([
                TextColumn::make('document_type')
                    ->searchable(),
                TextColumn::make('file_name')
                    ->searchable(),
                TextColumn::make('created_at')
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
                        $upload = $this->resolveUploadedFile($data['document_file'] ?? null);
                        unset($data['document_file']);

                        if ($upload instanceof TemporaryUploadedFile || $upload instanceof UploadedFile) {
                            $this->validateDocumentUpload($upload);
                            $dir = 'hrms/employees/'.$this->ownerRecord->getKey().'/documents';
                            $data['file_path'] = $upload->store($dir, 'public');
                            $data['file_name'] = $upload->getClientOriginalName();
                        }

                        $data['uploaded_by'] = Auth::user()?->getAttribute('loginId');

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
                    ->mutateDataUsing(function (array $data, EditAction $action): array {
                        $record = $action->getRecord();
                        if (! $record instanceof HrmsEmployeeDocument) {
                            return $data;
                        }

                        $upload = $this->resolveUploadedFile($data['document_file'] ?? null);
                        unset($data['document_file']);

                        if ($upload instanceof TemporaryUploadedFile || $upload instanceof UploadedFile) {
                            $this->validateDocumentUpload($upload);
                            if ($record->file_path && Storage::disk('public')->exists($record->file_path)) {
                                Storage::disk('public')->delete($record->file_path);
                            }
                            $dir = 'hrms/employees/'.$this->ownerRecord->getKey().'/documents';
                            $data['file_path'] = $upload->store($dir, 'public');
                            $data['file_name'] = $upload->getClientOriginalName();
                        }

                        return $data;
                    }),
                HrmsDeleteAction::make()
                    ->after(function (HrmsEmployeeDocument $record): void {
                        if ($record->file_path && Storage::disk('public')->exists($record->file_path)) {
                            Storage::disk('public')->delete($record->file_path);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Filament v4 keeps file upload state as an array (uuid-keyed). Resolve a single upload instance.
     */
    private function resolveUploadedFile(mixed $raw): TemporaryUploadedFile|UploadedFile|null
    {
        if ($raw instanceof TemporaryUploadedFile || $raw instanceof UploadedFile) {
            return $raw;
        }

        if (! is_array($raw)) {
            return null;
        }

        foreach ($raw as $item) {
            $resolved = $this->resolveUploadedFile($item);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return null;
    }

    private function validateDocumentUpload(TemporaryUploadedFile|UploadedFile $file): void
    {
        Validator::make(
            ['document_file' => $file],
            [
                'document_file' => [
                    'required',
                    'file',
                    'max:5120',
                    'mimetypes:'.implode(',', self::ALLOWED_MIMES),
                    'mimes:pdf,jpg,jpeg,png',
                ],
            ],
            [
                'document_file.max' => __('The document must not be larger than 5 MB.'),
                'document_file.mimetypes' => __('The document must be a PDF, JPG, or PNG file.'),
                'document_file.mimes' => __('The document must be a PDF, JPG, or PNG file.'),
            ],
        )->validate();
    }
}
