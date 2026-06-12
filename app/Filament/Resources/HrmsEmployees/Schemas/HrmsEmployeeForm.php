<?php

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Models\AmsHrQualification;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgWing;
use App\Models\Province;
use App\Support\HrmsEmployeeAppointmentTerms;
use App\Support\HrmsEmployeeReportingManager;
use App\Support\HrmsEmployeeRoleOrgPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogramTierBridge;
use App\Support\NavttcHqHierarchy;
use App\Support\NavttcHqHierarchyMapper;
use Carbon\Carbon;
use App\Support\HrmsOrganogram;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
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
                        self::hrmsDateField('dateOfBirth', 'Date of birth', maxDate: 'today')
                            ->live()
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                self::syncAppointmentTerms($set, $get);
                            }),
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
                        Textarea::make('address')
                            ->label('Residential address')
                            ->placeholder('Street, city, province')
                            ->rows(3)
                            ->columnSpanFull(),
                        View::make('filament.resources.hrms.employees.partials.profile-photo-upload')
                            ->columnSpanFull(),
                    ])
                    ->columns($cols),

                Section::make('Employment information')
                    ->schema(array_merge(
                        HrmsEmployeeNavttcHierarchyForm::schema(),
                        HrmsEmployeeLegacyOrgForm::schema(),
                        self::reportingManagerSchema(),
                        [
                            TextInput::make('employeeCode')
                                ->label('Employee code')
                                ->disabled()
                                ->dehydrated()
                                ->visible(fn ($livewire) => ! $isCreate($livewire)),
                            Select::make('employeeTypeId')
                                ->label('Name')
                                ->options(fn (): array => HrmsEmployeeType::formSelectOptions())
                                ->default(fn () => HrmsEmployeeType::query()->where('code', 'regular')->value('id'))
                                ->native(true)
                                ->required()
                                ->live()
                                ->placeholder('Select name')
                                ->afterStateUpdated(function (callable $set, callable $get): void {
                                    self::syncAppointmentTerms($set, $get);
                                }),
                            self::hrmsDateField('joiningDate', 'Joining date', required: true)
                                ->live()
                                ->afterStateUpdated(function (callable $set, callable $get): void {
                                    self::syncAppointmentTerms($set, $get);
                                }),
                            TextInput::make('duration')
                                ->label('Duration (remaining)')
                                ->placeholder('Auto-calculated from appointment type')
                                ->maxLength(255)
                                ->disabled()
                                ->dehydrated(),
                            self::hrmsDateField('dateOfRetirement', 'End date')
                                ->label(fn (callable $get): string => HrmsEmployeeAppointmentTerms::endDateFieldLabel(
                                    filled($get('employeeTypeId')) ? (int) $get('employeeTypeId') : null,
                                ))
                                ->disabled()
                                ->dehydrated(),
                        ],
                    ))
                    ->columns($cols),

                Section::make('Service records')
                    ->description('Add past and current postings. Use + Add More for additional rows.')
                    ->schema([
                        View::make('filament.resources.hrms.employees.partials.service-records-repeater')
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->collapsible()
                    ->collapsed(fn ($livewire): bool => $isCreate($livewire)),

                Section::make('Training records')
                    ->description('Add workshops, courses, and certifications. Use + Add More for additional rows.')
                    ->schema([
                        View::make('filament.resources.hrms.employees.partials.training-records-repeater')
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->collapsible()
                    ->collapsed(fn ($livewire): bool => $isCreate($livewire)),

                Section::make('Service & qualification documents')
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
                        View::make('filament.resources.hrms.employees.partials.pending-documents-upload')
                            ->columnSpanFull(),
                    ])
                    ->columns($cols)
                    ->collapsible()
                    ->collapsed(fn ($livewire): bool => $isCreate($livewire)),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function legacyPlacementFromGet(callable $get): array
    {
        return [
            'officeScope' => $get('officeScope'),
            'orgHeadId' => $get('orgHeadId') ?: HrmsOrganogram::headUnitId(),
            'orgRegionalOfficeId' => $get('orgRegionalOfficeId'),
            'orgSubOfficeId' => $get('orgSubOfficeId'),
            'orgWingId' => $get('orgWingId'),
            'orgSectionId' => $get('orgSectionId'),
            'orgSubSection1Id' => $get('orgSubSection1Id'),
            'orgSubSection2Id' => $get('orgSubSection2Id'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function hierarchyReportingManagerRoleCodes(): array
    {
        return [
            HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
        ];
    }

    public static function usesHierarchyReportingManagerLabel(?string $roleCode): bool
    {
        return $roleCode !== null
            && in_array($roleCode, self::hierarchyReportingManagerRoleCodes(), true);
    }

    /**
     * Parent organogram post one level above the resolved designation.
     */
    public static function resolveReportingManagerLabel(?string $roleCode, callable $get): ?string
    {
        if (! self::usesHierarchyReportingManagerLabel($roleCode)) {
            return null;
        }

        $label = match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => filled($get('navttcDirector'))
                ? (string) $get('navttcWing')
                : null,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => filled($get('navttcDd'))
                ? (string) $get('navttcDirector')
                : null,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => filled($get('navttcAdPost'))
                ? (string) $get('navttcDd')
                : null,
            default => null,
        };

        if (filled($label)) {
            return $label;
        }

        return self::resolveReportingManagerLabelFromOrgIds($roleCode, $get);
    }

    /**
     * Resolve reporting manager from stored org tier IDs (edit fill when navttc keys are absent).
     */
    private static function resolveReportingManagerLabelFromOrgIds(?string $roleCode, callable $get): ?string
    {
        return match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => filled($get('orgSectionId'))
                ? HrmsOrgWing::query()->find($get('orgWingId'))?->name
                : null,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => filled($get('orgSubSection1Id'))
                ? HrmsOrgSection::query()->find($get('orgSectionId'))?->name
                : null,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => filled($get('orgSubSection2Id'))
                ? HrmsOrgSection1::query()->find($get('orgSubSection1Id'))?->name
                : null,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyReportingManagerToFormData(array $data, ?int $excludeEmployeeId = null): array
    {
        $roleCode = $data['roleLevelCode'] ?? null;

        if (! self::usesHierarchyReportingManagerLabel(is_string($roleCode) ? $roleCode : null)) {
            return $data;
        }

        $get = fn (string $key): mixed => $data[$key] ?? null;
        $label = self::resolveReportingManagerLabel(is_string($roleCode) ? $roleCode : null, $get);
        $data['reportingManagerLabel'] = $label;
        $data['reportingManager'] = $label;

        $suggestedManager = self::suggestManagerIdFromData($data, $excludeEmployeeId);
        if ($suggestedManager) {
            $data['managerId'] = $suggestedManager;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function stripVirtualFormFields(array $data): array
    {
        unset($data['reportingManagerLabel'], $data['reportingManager']);

        return $data;
    }

    /**
     * @return array<int, TextInput|Hidden>
     */
    public static function reportingManagerSchema(): array
    {
        return [
            TextInput::make('reportingManagerLabel')
                ->label('Reporting manager')
                ->disabled()
                ->dehydrated(false)
                ->placeholder('Auto-selected from organogram')
                ->visible(fn (callable $get): bool => self::usesHierarchyReportingManagerLabel($get('roleLevelCode'))),
            Hidden::make('reportingManager')
                ->dehydrated()
                ->visible(fn (callable $get): bool => self::usesHierarchyReportingManagerLabel($get('roleLevelCode'))),
            Hidden::make('managerId')
                ->dehydrated()
                ->visible(fn (callable $get): bool => self::usesHierarchyReportingManagerLabel($get('roleLevelCode'))),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function suggestManagerIdFromData(array $data, ?int $excludeEmployeeId = null): ?int
    {
        $roleCode = $data['roleLevelCode'] ?? null;

        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            return null;
        }

        $get = fn (string $key): mixed => $data[$key] ?? null;

        if (! self::canResolveReportingManager($get)) {
            return null;
        }

        return HrmsEmployeeReportingManager::suggestId(
            self::mappedPlacementFromGet($get),
            is_string($roleCode) ? $roleCode : null,
            $excludeEmployeeId,
        );
    }

    public static function syncReportingManager(callable $set, callable $get, mixed $livewire): void
    {
        $roleCode = $get('roleLevelCode');
        $label = self::resolveReportingManagerLabel(is_string($roleCode) ? $roleCode : null, $get);

        $set('reportingManagerLabel', $label);
        $set('reportingManager', $label);

        if (! filled($label)) {
            $set('managerId', null);

            return;
        }

        $set('managerId', self::suggestManagerIdFromData([
            'roleLevelCode' => $roleCode,
            'officeScope' => $get('officeScope'),
            'navttcWing' => $get('navttcWing'),
            'navttcDirector' => $get('navttcDirector'),
            'navttcDd' => $get('navttcDd'),
            'navttcAdPost' => $get('navttcAdPost'),
            'orgHeadId' => $get('orgHeadId'),
            'orgRegionalOfficeId' => $get('orgRegionalOfficeId'),
            'orgSubOfficeId' => $get('orgSubOfficeId'),
            'orgWingId' => $get('orgWingId'),
            'orgSectionId' => $get('orgSectionId'),
            'orgSubSection1Id' => $get('orgSubSection1Id'),
            'orgSubSection2Id' => $get('orgSubSection2Id'),
        ], self::excludeEmployeeId($livewire)));
    }

    /**
     * @return array<string, mixed>
     */
    public static function mappedPlacementFromGet(callable $get): array
    {
        if (NavttcHqHierarchy::isHqPostRole($get('roleLevelCode'))) {
            if (filled($get('navttcWing'))) {
                $data = [
                    'roleLevelCode' => $get('roleLevelCode'),
                    'navttcWing' => $get('navttcWing'),
                    'navttcDirector' => $get('navttcDirector'),
                    'navttcDd' => $get('navttcDd'),
                    'navttcAdPost' => $get('navttcAdPost'),
                    'orgHeadId' => $get('orgHeadId') ?: HrmsOrganogram::headUnitId(),
                ];

                return HrmsOrganogramTierBridge::enrichPlacementFromTierIds(
                    NavttcHqHierarchyMapper::resolvePlacement($data),
                );
            }

            return HrmsOrganogramTierBridge::enrichPlacementFromTierIds(
                self::legacyPlacementFromGet($get),
            );
        }

        return HrmsOrganogramTierBridge::enrichPlacementFromTierIds(
            self::legacyPlacementFromGet($get),
        );
    }

    public static function canResolveReportingManager(callable $get): bool
    {
        $roleCode = $get('roleLevelCode');

        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            return false;
        }

        if (self::usesHierarchyReportingManagerLabel(is_string($roleCode) ? $roleCode : null)) {
            return filled(self::resolveReportingManagerLabel(is_string($roleCode) ? $roleCode : null, $get));
        }

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            return false;
        }

        return HrmsEmployeeRoleOrgPlacement::isPlacementComplete(
            self::legacyPlacementFromGet($get),
            $roleCode,
        );
    }

    private static function excludeEmployeeId(mixed $livewire): ?int
    {
        if (! is_object($livewire) || ! method_exists($livewire, 'getRecord')) {
            return null;
        }

        $record = $livewire->getRecord();

        return $record && method_exists($record, 'getKey') && $record->getKey()
            ? (int) $record->getKey()
            : null;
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

    private static function syncAppointmentTerms(callable $set, callable $get): void
    {
        $typeId = $get('employeeTypeId');
        if (! filled($typeId)) {
            return;
        }

        $type = HrmsEmployeeType::query()->find((int) $typeId);
        if (! $type instanceof HrmsEmployeeType) {
            return;
        }

        $terms = HrmsEmployeeAppointmentTerms::resolve(
            $type,
            $get('dateOfBirth'),
            $get('joiningDate'),
        );

        $set('duration', $terms['duration']);

        if (filled($terms['dateOfRetirement'])) {
            try {
                $set('dateOfRetirement', Carbon::parse($terms['dateOfRetirement'])->format('d-m-Y'));
            } catch (\Throwable) {
                $set('dateOfRetirement', $terms['dateOfRetirement']);
            }
        } else {
            $set('dateOfRetirement', null);
        }
    }
}
