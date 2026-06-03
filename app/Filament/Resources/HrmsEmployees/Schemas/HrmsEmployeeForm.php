<?php

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Models\AmsHrQualification;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\Province;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeDocumentStorage;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeReportingManager;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use Carbon\Carbon;
use Filament\Forms\Components\Repeater;
use App\Support\HrmsOrganogram;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsEmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        $isCreate = fn ($livewire): bool => $livewire instanceof CreateHrmsEmployee;

        return $schema
            ->components([
                Section::make('Personal information')
                    ->description('Identity, contact details, photo, and supporting documents.')
                    ->schema([
                        TextInput::make('firstName')
                            ->label('First name')
                            ->placeholder('e.g. Ali')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('lastName')
                            ->label('Last name')
                            ->placeholder('e.g. Khan')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->placeholder('name@navttc.gov.pk')
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->label('Mobile number')
                            ->tel()
                            ->placeholder('03xx-xxxxxxx')
                            ->maxLength(20)
                            ->nullable(),
                        TextInput::make('cnic')
                            ->label('CNIC')
                            ->placeholder('xxxxx-xxxxxxx-x')
                            ->maxLength(20)
                            ->nullable(),
                        self::hrmsDateField('dateOfBirth', 'Date of birth', maxDate: 'today'),
                        Select::make('gender')
                            ->label('Gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ])
                            ->native(true)
                            ->placeholder('Select gender')
                            ->nullable(),
                        TextInput::make('duration')
                            ->label('Duration')
                            ->placeholder('e.g. 6 months, 1 year')
                            ->maxLength(100)
                            ->nullable(),
                        Textarea::make('address')
                            ->label('Residential address')
                            ->placeholder('Street, city, province')
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('profilePhoto')
                            ->label('Profile photo')
                            ->image()
                            ->disk('public')
                            ->directory('hrms/profile-photos')
                            ->imageResizeMode('cover')
                            ->maxSize(2048)
                            ->nullable()
                            ->columnSpanFull(),
                        Repeater::make('pendingDocuments')
                            ->label('Supporting documents')
                            ->schema([
                                TextInput::make('documentType')
                                    ->label('Document type')
                                    ->placeholder('e.g. CNIC, degree, appointment letter')
                                    ->required()
                                    ->maxLength(100)
                                    ->columnSpan(['default' => 12, 'lg' => 5])
                                    ->extraFieldWrapperAttributes(['class' => 'hrms-employee-doc-type-field']),
                                FileUpload::make('file')
                                    ->label('File')
                                    ->required()
                                    ->acceptedFileTypes(HrmsEmployeeDocumentStorage::ALLOWED_MIMES)
                                    ->maxSize(5120)
                                    ->disk('public')
                                    ->storeFiles(false)
                                    ->columnSpan(['default' => 12, 'lg' => 7])
                                    ->extraFieldWrapperAttributes(['class' => 'hrms-employee-doc-file-field']),
                            ])
                            ->columns(12)
                            ->reorderable(false)
                            ->defaultItems(0)
                            ->addActionLabel('Add documents')
                            ->extraAttributes(['class' => 'hrms-employee-documents-repeater'])
                            ->visible(fn ($livewire): bool => $isCreate($livewire))
                            ->columnSpanFull(),
                    ])
                    ->columns($cols),

                Section::make('NAVTTC Role & HQ Organogram')
                    ->description('Assign NAVTTC role and map the employee to the HQ organogram.')
                    ->schema(array_merge(
                        self::roleAndOrgSchema(),
                        self::designationPickSchema(),
                    ))
                    ->columns($cols),

                Section::make('Job information')
                    ->description('Employment details.')
                    ->schema([
                        TextInput::make('employeeCode')
                            ->label('Employee code')
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn ($livewire) => ! $isCreate($livewire)),
                        Select::make('employeeTypeId')
                            ->label('Job type')
                            ->options(fn (): array => HrmsEmployeeType::query()
                                ->active()
                                ->orderBy('sortOrder')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (HrmsEmployeeType $type): array => [
                                    $type->id => $type->name,
                                ])
                                ->all())
                            ->default(fn () => HrmsEmployeeType::query()->where('code', 'full_time')->value('id'))
                            ->native(true)
                            ->required()
                            ->placeholder('Select job type'),
                        self::hrmsDateField('joiningDate', 'Joining date', required: true),
                        Select::make('managerId')
                            ->label('Reporting manager')
                            ->options(function ($livewire): array {
                                $query = HrmsEmployee::query()
                                    ->where('status', 'active')
                                    ->where('isActive', true)
                                    ->orderBy('firstName')
                                    ->orderBy('lastName');

                                if (property_exists($livewire, 'record')
                                    && $livewire->record instanceof HrmsEmployee
                                    && $livewire->record->exists) {
                                    $query->whereKeyNot($livewire->record->getKey());
                                }

                                return $query->get()->mapWithKeys(fn (HrmsEmployee $e): array => [
                                    $e->id => $e->full_name.' ('.$e->employeeCode.')',
                                ])->all();
                            })
                            ->native(true)
                            ->nullable(),
                    ])
                    ->columns($cols),

                Section::make('Official service and qualifications')
                    ->description('Service and qualification details.')
                    ->schema([
                        TextInput::make('empNumber')
                            ->label('Official employee number')
                            ->placeholder('Optional')
                            ->maxLength(50)
                            ->nullable()
                            ->unique(ignoreRecord: true),
                        TextInput::make('specialization')
                            ->label('Specialization')
                            ->placeholder('Optional')
                            ->maxLength(255)
                            ->nullable(),
                        self::hrmsDateField('dateOfRetirement', 'Date of retirement'),
                        Select::make('domicileProvinceId')
                            ->label('Domicile (province)')
                            ->options(fn () => Province::query()->orderBy('provinceName', 'asc')->pluck('provinceName', 'provinceId'))
                            ->native(true)
                            ->nullable(),
                        Select::make('qualificationId')
                            ->label('Qualification')
                            ->options(fn () => AmsHrQualification::query()
                                ->where('active', 1)
                                ->orderBy('index_no', 'asc')
                                ->pluck('name', 'id'))
                            ->native(true)
                            ->nullable(),
                    ])
                    ->columns($cols)
                    ->collapsible()
                    ->collapsed(fn ($livewire): bool => $isCreate($livewire)),
            ]);
    }

    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    private static function roleAndOrgSchema(): array
    {
        $headDefault = fn (): ?int => HrmsOrganogram::headUnitId();

        $parentIdFor = function (callable $get, string $level): ?int {
            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            if (! $parentLevel) {
                return null;
            }
            $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel];
            $value = $get($parentField);

            return filled($value) ? (int) $value : null;
        };

        return [
            Select::make('roleLevelCode')
                ->label('NAVTTC role')
                ->options(fn (): array => HrmsNavttcRoleLevels::selectOptions())
                ->native(true)
                ->required()
                ->live()
                ->afterStateUpdated(function (callable $set, callable $get, $state, $livewire): void {
                    $placement = HrmsEmployeeRoleOrgPlacement::resetPlacementForRoleChange(
                        [
                            'orgHeadId' => HrmsOrganogram::headUnitId(),
                            'orgWingId' => $get('orgWingId'),
                            'orgSectionId' => $get('orgSectionId'),
                            'orgSubSection1Id' => $get('orgSubSection1Id'),
                            'orgSubSection2Id' => $get('orgSubSection2Id'),
                        ],
                        is_string($state) ? $state : null,
                    );
                    foreach ($placement as $field => $value) {
                        $set($field, $value);
                    }
                    $set('designationPick', null);
                    self::syncReportingManager($set, $get, $livewire);
                })
                ->helperText('Select role to continue.'),
            Select::make('orgHeadId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD])
                ->options(fn (): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_HEAD,
                    null,
                ))
                ->default($headDefault)
                ->native(true)
                ->disabled()
                ->dehydrated()
                ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_HEAD,
                ))
                ->helperText('Head office root node.'),
            Select::make('orgWingId')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_WING,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_WING) ?? $headDefault(),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_WING,
                ))
                ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_WING,
                ))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);
                    $set('designationPick', null);
                    self::syncReportingManager($set, $get, $livewire);
                }),
            Select::make('orgSectionId')
                ->label('Director (section)')
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SECTION,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SECTION),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SECTION,
                ))
                ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SECTION,
                ))
                ->disabled(fn (callable $get): bool => ! $get('orgWingId'))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SECTION);
                    $set('designationPick', null);
                    self::syncReportingManager($set, $get, $livewire);
                }),
            Select::make('orgSubSection1Id')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_1),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->live()
                ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                ))
                ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                ))
                ->disabled(fn (callable $get): bool => ! $get('orgSectionId'))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SUB_SECTION_1);
                    $set('designationPick', null);
                    self::syncReportingManager($set, $get, $livewire);
                }),
            Select::make('orgSubSection2Id')
                ->label(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2])
                ->options(fn (callable $get): array => HrmsEmployeeOrgPlacement::optionsForLevel(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    $parentIdFor($get, HrmsOrganogram::LEVEL_SUB_SECTION_2),
                    $get('roleLevelCode'),
                ))
                ->native(true)
                ->nullable()
                ->visible(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelVisible(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                ))
                ->required(fn (callable $get): bool => HrmsEmployeeRoleOrgPlacement::isLevelRequired(
                    $get('roleLevelCode'),
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                ))
                ->disabled(fn (callable $get): bool => ! $get('orgSubSection1Id'))
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    $set('designationPick', null);
                    self::syncReportingManager($set, $get, $livewire);
                }),
        ];
    }

    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    private static function designationPickSchema(): array
    {
        return [
            Select::make('designationPick')
                ->label('Designation / post')
                ->options(function (callable $get): array {
                    $placement = self::placementFromGet($get);

                    return HrmsEmployeeDesignationOptions::optionsForForm(
                        $get('roleLevelCode'),
                        HrmsEmployeeOrgPlacement::departmentIdForPlacement($placement),
                        $placement,
                    );
                })
                ->native(true)
                ->required()
                ->disabled(function (callable $get): bool {
                    if (! filled($get('roleLevelCode'))) {
                        return true;
                    }

                    return ! HrmsEmployeeRoleOrgPlacement::isPlacementComplete(
                        self::placementFromGet($get),
                        $get('roleLevelCode'),
                    );
                })
                ->dehydrated(true)
                ->live()
                ->afterStateUpdated(function (callable $set, callable $get, $livewire): void {
                    self::syncReportingManager($set, $get, $livewire);
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function placementFromGet(callable $get): array
    {
        return [
            'orgHeadId' => $get('orgHeadId') ?: HrmsOrganogram::headUnitId(),
            'orgWingId' => $get('orgWingId'),
            'orgSectionId' => $get('orgSectionId'),
            'orgSubSection1Id' => $get('orgSubSection1Id'),
            'orgSubSection2Id' => $get('orgSubSection2Id'),
        ];
    }

    private static function hrmsDateField(
        string $name,
        string $label,
        bool $required = false,
        ?string $maxDate = null,
        ?string $minDate = null,
    ): TextInput {
        $attributes = ['class' => 'hrms-flatpickr-date-input'];
        if ($maxDate === 'today') {
            $attributes['data-max-date'] = 'today';
        }
        if ($minDate === 'today') {
            $attributes['data-min-date'] = 'today';
        }

        $field = TextInput::make($name)
            ->label($label)
            ->placeholder('dd-mm-yyyy')
            ->autocomplete('off')
            ->extraInputAttributes($attributes)
            ->dehydrateStateUsing(function (mixed $state): ?string {
                if (! filled($state)) {
                    return null;
                }

                $value = trim((string) $state);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    return $value;
                }

                try {
                    return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
                } catch (\Throwable) {
                    return $value;
                }
            })
            ->formatStateUsing(function (mixed $state): ?string {
                if (! filled($state)) {
                    return null;
                }

                try {
                    return Carbon::parse((string) $state)->format('d-m-Y');
                } catch (\Throwable) {
                    return (string) $state;
                }
            });

        if ($required) {
            $field->required();
        }

        return $field;
    }

    private static function syncReportingManager(callable $set, callable $get, mixed $livewire): void
    {
        $excludeId = null;
        if (is_object($livewire)
            && property_exists($livewire, 'record')
            && $livewire->record instanceof HrmsEmployee
            && $livewire->record->exists) {
            $excludeId = (int) $livewire->record->getKey();
        }

        $managerId = HrmsEmployeeReportingManager::suggestId(
            self::placementFromGet($get),
            $get('roleLevelCode'),
            $excludeId,
        );

        if ($managerId) {
            $set('managerId', $managerId);
        }
    }
}
