<?php

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Models\AmsHrQualification;
use App\Models\HrmsDepartment;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsProject;
use App\Models\Province;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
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
                    ->description(fn ($livewire): ?string => $isCreate($livewire)
                        ? 'Enter name and contact details first. This step only creates the employee record.'
                        : null)
                    ->schema([
                        TextInput::make('firstName')
                            ->placeholder('First name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('lastName')
                            ->placeholder('Last name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->tel()
                            ->placeholder('Optional')
                            ->maxLength(20)
                            ->nullable(),
                        TextInput::make('cnic')
                            ->placeholder('Optional')
                            ->maxLength(20)
                            ->nullable(),
                        DatePicker::make('dateOfBirth')
                            ->native(false),
                        Select::make('gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ])
                            ->native(true)
                            ->nullable(),
                        Textarea::make('address')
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
                    ])
                    ->columns($cols),

                Section::make('NAVTTC role & HQ organogram')
                    ->description('Choose the hierarchy role first. Only the organogram levels above that role are shown (e.g. Executive Director does not select a wing).')
                    ->schema(array_merge(
                        self::roleAndOrgSchema(),
                        self::designationPickSchema(),
                    ))
                    ->columns($cols),

                Section::make('Job information')
                    ->description('Department, manager, and employment details. Legacy department remains available alongside organogram placement.')
                    ->schema([
                        TextInput::make('employeeCode')
                            ->label('Employee code')
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn ($livewire) => ! $isCreate($livewire)),
                        Select::make('departmentId')
                            ->label('Department')
                            ->options(fn () => HrmsDepartment::query()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->native(true)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (callable $set): void {
                                $set('designationPick', null);
                            }),
                        Select::make('managerId')
                            ->label('Manager')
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
                        Select::make('employeeTypeId')
                            ->label('Employment type')
                            ->options(fn () => HrmsEmployeeType::query()
                                ->active()
                                ->orderBy('sortOrder')
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->default(fn () => HrmsEmployeeType::query()->where('code', 'full_time')->value('id'))
                            ->native(true)
                            ->required(),
                        DatePicker::make('joiningDate')
                            ->required()
                            ->native(false),
                        Select::make('projectId')
                            ->label('Project')
                            ->options(fn () => HrmsProject::query()->orderBy('projectName')->get()->mapWithKeys(fn (HrmsProject $p) => [
                                $p->id => trim(($p->projectCode ? $p->projectCode.' — ' : '').$p->projectName),
                            ]))
                            ->native(true)
                            ->nullable(),
                    ])
                    ->columns($cols),

                Section::make('Official service and qualifications')
                    ->description('Official employee number, area of specialization, expected retirement, domicile for service rules, and highest recorded qualification.')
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
                        DatePicker::make('dateOfRetirement')
                            ->label('Date of retirement')
                            ->native(false)
                            ->nullable(),
                        Select::make('domicileProvinceId')
                            ->label('Domicile (province)')
                            ->options(fn () => Province::query()->orderBy('provinceName')->pluck('provinceName', 'provinceId'))
                            ->native(true)
                            ->nullable(),
                        Select::make('qualificationId')
                            ->label('Qualification')
                            ->options(fn () => AmsHrQualification::query()
                                ->where('active', 1)
                                ->orderBy('index_no')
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
                ->afterStateUpdated(function (callable $set, callable $get, $state): void {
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
                })
                ->helperText('Role controls which organogram levels you must fill in.'),
            Placeholder::make('orgRoleHint')
                ->label('Placement guidance')
                ->content(fn (callable $get): string => HrmsEmployeeRoleOrgPlacement::formHint($get('roleLevelCode'))
                    ?? 'Select a NAVTTC role to see organogram steps.')
                ->visible(fn (callable $get): bool => filled($get('roleLevelCode')))
                ->columnSpanFull(),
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
                ->helperText('Executive Director node — wings report under this head.'),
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
                ->afterStateUpdated(function (callable $set, $state): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_WING);
                    $legacyDeptId = HrmsEmployeeOrgPlacement::legacyDepartmentIdForWing(
                        filled($state) ? (int) $state : null,
                    );
                    if ($legacyDeptId) {
                        $set('departmentId', $legacyDeptId);
                    }
                    $set('designationPick', null);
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
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SECTION);
                    $set('designationPick', null);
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
                ->afterStateUpdated(function (callable $set): void {
                    HrmsEmployeeOrgPlacement::clearDescendants($set, HrmsOrganogram::LEVEL_SUB_SECTION_1);
                    $set('designationPick', null);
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
                ->afterStateUpdated(fn (callable $set) => $set('designationPick', null)),
            Placeholder::make('orgPlacementPath')
                ->label('Placement path')
                ->content(fn (callable $get): string => HrmsEmployeeOrgPlacement::formatPlacementPath(
                    filled($get('orgHeadId')) ? (int) $get('orgHeadId') : $headDefault(),
                    filled($get('orgWingId')) ? (int) $get('orgWingId') : null,
                    filled($get('orgSectionId')) ? (int) $get('orgSectionId') : null,
                    filled($get('orgSubSection1Id')) ? (int) $get('orgSubSection1Id') : null,
                    filled($get('orgSubSection2Id')) ? (int) $get('orgSubSection2Id') : null,
                ) ?: '—')
                ->visible(fn (callable $get): bool => filled($get('roleLevelCode')))
                ->columnSpanFull(),
            Placeholder::make('orgPlacementValidation')
                ->label('')
                ->content(fn (callable $get): string => HrmsEmployeeRoleOrgPlacement::validatePlacement(
                    [
                        'orgHeadId' => $get('orgHeadId') ?: $headDefault(),
                        'orgWingId' => $get('orgWingId'),
                        'orgSectionId' => $get('orgSectionId'),
                        'orgSubSection1Id' => $get('orgSubSection1Id'),
                        'orgSubSection2Id' => $get('orgSubSection2Id'),
                    ],
                    $get('roleLevelCode'),
                ) ?? '')
                ->visible(fn (callable $get): bool => filled($get('roleLevelCode'))
                    && HrmsEmployeeRoleOrgPlacement::validatePlacement(
                        [
                            'orgHeadId' => $get('orgHeadId') ?: $headDefault(),
                            'orgWingId' => $get('orgWingId'),
                            'orgSectionId' => $get('orgSectionId'),
                            'orgSubSection1Id' => $get('orgSubSection1Id'),
                            'orgSubSection2Id' => $get('orgSubSection2Id'),
                        ],
                        $get('roleLevelCode'),
                    ) !== null)
                ->columnSpanFull(),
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
                        filled($get('departmentId')) ? (int) $get('departmentId') : null,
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
                ->helperText(function (callable $get): ?string {
                    if (! filled($get('roleLevelCode'))) {
                        return 'Select a role first.';
                    }
                    if (HrmsEmployeeRoleOrgPlacement::isPlacementComplete(
                        self::placementFromGet($get),
                        $get('roleLevelCode'),
                    )) {
                        return 'Posts matching the selected role and organogram branch.';
                    }

                    return 'Complete the organogram steps above to unlock designations.';
                })
                ->dehydrated(true),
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
}
