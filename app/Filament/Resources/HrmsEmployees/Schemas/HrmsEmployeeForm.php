<?php

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Models\District;
use App\Models\HrmsQualification;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsDesignation;
use App\Models\HrmsProject;
use App\Models\HrmsQuota;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgWing;
use App\Models\Province;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeePersonalInfoRules;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsEmployeeTypeTerms;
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
            ->dense()
            ->components([
                Section::make('Personal information')
                    ->collapsible(fn ($livewire): bool => ! $isCreate($livewire))
                    ->collapsed(fn ($livewire): bool => ! $isCreate($livewire))
                    ->schema([
                        TextInput::make('fullName')
                            ->label('Full Name')
                            ->placeholder('e.g. Ali Khan')
                            ->required()
                            ->rules(HrmsEmployeePersonalInfoRules::fullNameRules())
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages())
                            ->maxLength(HrmsEmployeePersonalInfoRules::FULL_NAME_MAX),
                        TextInput::make('fatherName')
                            ->label("Father's name")
                            ->placeholder('e.g. Muhammad Khan')
                            ->maxLength(150)
                            ->nullable(),
                        Select::make('maritalStatus')
                            ->label('Marital status')
                            ->options(self::maritalStatusOptions())
                            ->searchable()
                            ->placeholder('Select marital status')
                            ->live()
                            ->required()
                            ->afterStateUpdated(function (callable $set, $state): void {
                                if ($state !== 'married') {
                                    $set('spouseName', null);
                                    $set('spouseInService', null);
                                    $set('spouseDepartment', null);
                                    $set('spouseCity', null);
                                }
                            }),
                        TextInput::make('spouseName')
                            ->label('Spouse Name')
                            ->maxLength(150)
                            ->nullable()
                            ->visible(fn (callable $get): bool => $get('maritalStatus') === 'married'),
                        Select::make('spouseInService')
                            ->label('Whether spouse is in-service?')
                            ->options(self::yesNoOptions())
                            ->searchable()
                            ->placeholder('Select spouse in-service status')
                            ->live()
                            ->nullable()
                            ->visible(fn (callable $get): bool => $get('maritalStatus') === 'married')
                            ->afterStateUpdated(function (callable $set, $state): void {
                                if ($state !== 'yes') {
                                    $set('spouseDepartment', null);
                                    $set('spouseCity', null);
                                }
                            }),
                        TextInput::make('spouseDepartment')
                            ->label('Name of department with city')
                            ->placeholder('e.g. Finance Department, Islamabad')
                            ->maxLength(250)
                            ->required(fn (callable $get): bool => $get('maritalStatus') === 'married' && $get('spouseInService') === 'yes')
                            ->nullable()
                            ->visible(fn (callable $get): bool => $get('maritalStatus') === 'married' && $get('spouseInService') === 'yes'),
                        Hidden::make('spouseCity')
                            ->dehydrated()
                            ->default(null),
                        TextInput::make('email')
                            ->label('Email Address (Personal)')
                            ->email()
                            ->placeholder('name@navttc.gov.pk')
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('officialEmail')
                            ->label('Email Address (Official) (If any)')
                            ->email()
                            ->placeholder('name@navttc.gov.pk')
                            ->maxLength(150)
                            ->unique(ignoreRecord: true)
                            ->nullable(),
                        TextInput::make('phone')
                            ->label('Mobile Number')
                            ->tel()
                            ->placeholder('0300-1234567')
                            ->required()
                            ->rules(HrmsEmployeePersonalInfoRules::pakistaniMobileRules())
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages())
                            ->maxLength(12)
                            ->live(onBlur: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => HrmsEmployeePersonalInfoRules::normalizeMobile($state))
                            ->afterStateUpdated(function (callable $set, ?string $state): void {
                                $normalized = HrmsEmployeePersonalInfoRules::normalizeMobile($state);
                                if ($normalized !== null && $normalized !== $state) {
                                    $set('phone', $normalized);
                                }
                            }),
                        TextInput::make('officePhone')
                            ->label('Office Phone No. (If any)')
                            ->tel()
                            ->placeholder('051-1234567')
                            ->rules(HrmsEmployeePersonalInfoRules::pakistaniOfficePhoneRules())
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages())
                            ->maxLength(12)
                            ->nullable()
                            ->live(onBlur: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => HrmsEmployeePersonalInfoRules::normalizeOfficePhone($state))
                            ->afterStateUpdated(function (callable $set, ?string $state): void {
                                $normalized = HrmsEmployeePersonalInfoRules::normalizeOfficePhone($state);
                                if ($normalized !== null && $normalized !== $state) {
                                    $set('officePhone', $normalized);
                                }
                            }),
                        TextInput::make('emergencyContactNumber')
                            ->label('Emergency contact number')
                            ->tel()
                            ->placeholder('0300-1234567')
                            ->rules(HrmsEmployeePersonalInfoRules::pakistaniMobileRules())
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages())
                            ->maxLength(12)
                            ->required()
                            ->live(onBlur: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => HrmsEmployeePersonalInfoRules::normalizeMobile($state))
                            ->afterStateUpdated(function (callable $set, ?string $state): void {
                                $normalized = HrmsEmployeePersonalInfoRules::normalizeMobile($state);
                                if ($normalized !== null && $normalized !== $state) {
                                    $set('emergencyContactNumber', $normalized);
                                }
                            }),
                        TextInput::make('emergencyContactName')
                            ->label('Name of the person to contact in case of emergency')
                            ->maxLength(150)
                            ->nullable(),
                        TextInput::make('emergencyContactRelationship')
                            ->label('Relationship')
                            ->placeholder('e.g. Father, Spouse, Sibling')
                            ->maxLength(100)
                            ->nullable(),
                        Select::make('dualNationality')
                            ->label('Dual Nationality')
                            ->options(self::yesNoOptions())
                            ->searchable()
                            ->placeholder('Select dual nationality')
                            ->live()
                            ->nullable()
                            ->afterStateUpdated(function (callable $set, $state): void {
                                if ($state !== 'yes') {
                                    $set('dualNationalityCountry', null);
                                }
                            }),
                        TextInput::make('dualNationalityCountry')
                            ->label('Name of the Country')
                            ->placeholder('e.g. United Kingdom')
                            ->maxLength(100)
                            ->required(fn (callable $get): bool => $get('dualNationality') === 'yes')
                            ->nullable()
                            ->visible(fn (callable $get): bool => $get('dualNationality') === 'yes'),
                        TextInput::make('cnic')
                            ->label('CNIC No.')
                            ->placeholder('xxxxx-xxxxxxx-x')
                            ->required()
                            ->rules(HrmsEmployeePersonalInfoRules::cnicRules())
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages())
                            ->maxLength(15)
                            ->live(onBlur: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => HrmsEmployeePersonalInfoRules::normalizeCnic($state))
                            ->afterStateUpdated(function (callable $set, ?string $state): void {
                                $normalized = HrmsEmployeePersonalInfoRules::normalizeCnic($state);
                                if ($normalized !== null && $normalized !== $state) {
                                    $set('cnic', $normalized);
                                }
                            }),
                        TextInput::make('passportNo')
                            ->label('Passport No. (Optional)')
                            ->maxLength(50)
                            ->nullable(),
                        self::hrmsDateField('dateOfBirth', 'Date of Birth', required: true, maxDate: 'today')
                            ->rules(HrmsEmployeePersonalInfoRules::dateOfBirthRules())
                            ->live()
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                self::syncAppointmentTerms($set, $get);
                                self::syncDeputationSuperannuation($set, $get);
                                self::syncDeputationDates($set, $get);
                            }),
                        Select::make('domicileProvinceId')
                            ->label('Domicile (Province)')
                            ->options(function (callable $get): array {
                                $options = Province::query()
                                    ->orderBy('provinceName', 'asc')
                                    ->pluck('provinceName', 'provinceId')
                                    ->all();
                                $selected = $get('domicileProvinceId');
                                if (filled($selected)
                                    && ! array_key_exists((int) $selected, $options)
                                    && ! array_key_exists((string) $selected, $options)
                                ) {
                                    $province = Province::query()->find((int) $selected);
                                    if ($province) {
                                        $options[(int) $province->provinceId] = (string) $province->provinceName;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->placeholder('Select province')
                            ->live()
                            ->required()
                            ->afterStateUpdated(fn (callable $set) => $set('domicileDistrictId', null)),
                        Select::make('domicileDistrictId')
                            ->label('Domicile (District)')
                            ->options(function (callable $get): array {
                                $options = self::domicileDistrictOptions($get('domicileProvinceId'));
                                $selected = $get('domicileDistrictId');
                                if (filled($selected)
                                    && ! array_key_exists((int) $selected, $options)
                                    && ! array_key_exists((string) $selected, $options)
                                ) {
                                    $district = District::query()->find((int) $selected);
                                    if ($district) {
                                        $options[(int) $district->districtId] = (string) $district->districtName;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->placeholder(fn (callable $get): string => filled($get('domicileProvinceId'))
                                ? 'Select district'
                                : 'Select province first')
                            ->live()
                            ->disabled(fn (callable $get): bool => ! filled($get('domicileProvinceId')))
                            ->nullable(),
                        TextInput::make('placeOfBirth')
                            ->label('Place of Birth')
                            ->maxLength(150)
                            ->nullable(),
                        Select::make('gender')
                            ->label('Gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ])
                            ->searchable()
                            ->placeholder('Select gender')
                            ->required(),
                        Select::make('bloodGroup')
                            ->label('Blood group')
                            ->options([
                                'A+' => 'A+',
                                'A-' => 'A-',
                                'B+' => 'B+',
                                'B-' => 'B-',
                                'AB+' => 'AB+',
                                'AB-' => 'AB-',
                                'O+' => 'O+',
                                'O-' => 'O-',
                            ])
                            ->searchable()
                            ->placeholder('Select blood group')
                            ->required(),
                        View::make('filament.resources.hrms.employees.partials.profile-photo-upload')
                            ->columnSpanFull(),
                        TextInput::make('chronicDisease')
                            ->label('Chronic Disease (if any)')
                            ->placeholder('e.g. Diabetes, Hypertension')
                            ->maxLength(255)
                            ->nullable(),
                        Textarea::make('address')
                            ->label('Residential/Postal Address')
                            ->placeholder('Street, city, province')
                            ->rows(3)
                            ->columnSpanFull()
                            ->required()
                            ->maxLength(HrmsEmployeePersonalInfoRules::ADDRESS_MAX)
                            ->validationMessages(HrmsEmployeePersonalInfoRules::validationMessages()),
                        Textarea::make('permanentAddress')
                            ->label('Permanent Address')
                            ->placeholder('Street, city, province')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(HrmsEmployeePersonalInfoRules::ADDRESS_MAX),
                        TextInput::make('bankBranchName')
                            ->label('Bank / Branch Name')
                            ->maxLength(255)
                            ->nullable(),
                        TextInput::make('accountNumberIban')
                            ->label('Account Number (IBAN)')
                            ->maxLength(50)
                            ->nullable(),
                        TextInput::make('accountTitle')
                            ->label('Title of Account')
                            ->maxLength(150)
                            ->nullable(),
                        View::make('filament.resources.hrms.employees.partials.family-members-personal-section')
                            ->columnSpanFull()
                            ->visible(fn ($livewire): bool => ! $isCreate($livewire)),
                    ])
                    ->columns($cols),

                Section::make('Employment Detail')
                    ->collapsible(fn ($livewire): bool => ! $isCreate($livewire))
                    ->collapsed(fn ($livewire): bool => ! $isCreate($livewire))
                    ->schema([
                        Select::make('employeeTypeId')
                            ->label('Type of Employment')
                            ->options(function (callable $get): array {
                                $options = HrmsAdPortalAccess::employmentTypeSelectOptions();
                                $selected = $get('employeeTypeId');
                                if (filled($selected)
                                    && ! array_key_exists((int) $selected, $options)
                                    && ! array_key_exists((string) $selected, $options)
                                ) {
                                    $type = HrmsEmployeeType::query()->find((int) $selected);
                                    if ($type) {
                                        $options[(int) $type->id] = (string) $type->name;
                                    }
                                }

                                return $options;
                            })
                            ->default(function (): ?int {
                                $options = HrmsAdPortalAccess::employmentTypeSelectOptions();
                                $preferred = HrmsEmployeeType::defaultEmploymentDetailTypeId();
                                if ($preferred !== null && array_key_exists($preferred, $options)) {
                                    return $preferred;
                                }

                                $first = array_key_first($options);

                                return $first !== null ? (int) $first : null;
                            })
                            ->searchable()
                            ->placeholder('Select type of employment')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                $set('projectId', null);
                                $set('contractScheme', null);
                                $set('designationId', null);
                                $set('payScaleGrade', null);
                                $set('quotaId', null);
                                $set('governmentServiceEntryDate', null);
                                $set('joiningDate', null);
                                $set('previousDepartmentName', null);
                                $set('previousDesignationWithBps', null);
                                $set('initialDeputationPeriodYears', null);
                                $set('deputationCompletionDate', null);
                                $set('firstTimePostingInNavttc', null);
                                $set('deputationTermNumber', null);
                                $set('deputationFileNo', null);
                                $set('deputationExtensionYears', null);
                                $set('deputationExtendedFrom', null);
                                $set('deputationExpiryDate', null);
                                $set('initialContractPeriodMonths', null);
                                $set('contractInitialExpiryDate', null);
                                $set('contractExtensionMonths', null);
                                $set('contractExtendedFrom', null);
                                $set('contractExpiryDate', null);
                                $set('resourcePersonTermDays', null);
                                $set('resourcePersonExpiryDate', null);
                                $set('dateOfRetirement', null);
                                self::syncAppointmentTerms($set, $get);
                                self::syncDeputationSuperannuation($set, $get);
                                if (self::isDeputationEmploymentType($get('employeeTypeId'))) {
                                    $set('initialDeputationPeriodYears', 3);
                                    self::syncDeputationDates($set, $get);
                                }
                                if (self::isContractEmploymentType($get('employeeTypeId'))) {
                                    if (self::isContractSpps($get('employeeTypeId'))) {
                                        $set('contractScheme', 'spps');
                                    } else {
                                        $set('contractScheme', 'psdp');
                                    }
                                    $set('initialContractPeriodMonths', 12);
                                    self::syncContractDates($set, $get);
                                }
                                if (self::isResourcePersonEmploymentType($get('employeeTypeId'))) {
                                    $set('resourcePersonTermDays', 89);
                                    self::syncFixedTermDates($set, $get);
                                }
                                if (self::isShortTermEmploymentType($get('employeeTypeId'))) {
                                    $set('resourcePersonTermDays', 89);
                                    self::syncFixedTermDates($set, $get);
                                }
                            }),
                        Select::make('contractScheme')
                            ->label('Contract Type')
                            ->options([
                                'psdp' => 'Project Pay Scales (Under PSDP)',
                                'spps' => 'Special Professional Pay Scales',
                            ])
                            ->searchable()
                            ->placeholder('Select contract type')
                            ->dehydrated()
                            ->hidden()
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                $set('projectId', null);
                                $set('designationId', null);
                                $set('payScaleGrade', null);
                                $set('initialContractPeriodMonths', 12);
                                self::syncContractDates($set, $get);
                            }),
                        Select::make('projectId')
                            ->label('Project Name')
                            ->options(function (callable $get): array {
                                $options = HrmsProject::selectOptionsForEmployeeType($get('employeeTypeId'));
                                $selected = $get('projectId');
                                if (filled($selected)
                                    && ! array_key_exists((string) $selected, $options)
                                    && ! array_key_exists((int) $selected, $options)
                                ) {
                                    $project = HrmsProject::query()->find((int) $selected);
                                    if ($project) {
                                        $options[(string) $project->id] = (string) $project->name;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->placeholder('Select project')
                            ->live()
                            ->visible(fn (callable $get): bool => self::isContractPsdp($get('employeeTypeId'), $get('contractScheme'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isContractPsdp($get('employeeTypeId'), $get('contractScheme'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->dehydrated()
                            ->afterStateUpdated(function (callable $set): void {
                                $set('designationId', null);
                                $set('payScaleGrade', null);
                            }),
                        Select::make('designationId')
                            ->label(fn (callable $get): string => self::isDeputationEmploymentType($get('employeeTypeId'))
                                ? 'Deputation against the post of'
                                : 'Designation')
                            ->options(function (callable $get): array {
                                $options = HrmsDesignation::selectOptionsForEmployeeType(
                                    $get('employeeTypeId'),
                                    $get('projectId'),
                                    self::isContractSpps($get('employeeTypeId'), $get('contractScheme'))
                                        || self::isResourcePersonEmploymentType($get('employeeTypeId')),
                                );
                                $selected = $get('designationId');
                                if (filled($selected)
                                    && ! array_key_exists((string) $selected, $options)
                                    && ! array_key_exists((int) $selected, $options)
                                ) {
                                    $designation = HrmsDesignation::query()->find((int) $selected);
                                    if ($designation) {
                                        $options[(string) $designation->id] = (string) $designation->name;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->placeholder(fn (callable $get): string => self::contractDesignationPlaceholder($get))
                            ->disabled(function (callable $get): bool {
                                if (self::isResourcePersonEmploymentType($get('employeeTypeId'))) {
                                    return ! filled($get('employeeTypeId'));
                                }

                                if (self::isShortTermEmploymentType($get('employeeTypeId'))) {
                                    return ! filled($get('projectId'));
                                }

                                if (self::isRegularEmploymentType($get('employeeTypeId'))
                                    || self::isDeputationEmploymentType($get('employeeTypeId'))) {
                                    return ! filled($get('employeeTypeId'));
                                }

                                if (self::isContractEmploymentType($get('employeeTypeId'))) {
                                    return ! self::canSelectContractDesignation($get);
                                }

                                return true;
                            })
                            ->dehydrated()
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->live()
                            ->afterStateUpdated(function (callable $set, mixed $state, callable $get): void {
                                self::syncPayScaleGradeFromDesignation($set, $state);
                            }),
                        // --- Regular only ---
                        self::hrmsDateField('governmentServiceEntryDate', 'Date of Entry into Government Service', maxDate: 'today')
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId')))
                            ->validationAttribute(__('Date of Entry into Government Service')),
                        self::hrmsDateField('joiningDate', 'Date of joining in NAVTTC', maxDate: 'today')
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->validationAttribute(__('Date of joining in NAVTTC'))
                            ->live()
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                self::syncAppointmentTerms($set, $get);
                                self::syncDeputationDates($set, $get);
                                self::syncContractDates($set, $get);
                                self::syncFixedTermDates($set, $get);
                            }),
                        TextInput::make('payScaleGrade')
                            ->label(fn (callable $get): string => self::isDeputationEmploymentType($get('employeeTypeId'))
                                ? 'Pay Scale Grade in NAVTTC'
                                : 'Pay Scale Grade')
                            ->placeholder(fn (callable $get): string => filled($get('designationId'))
                                ? 'From designation'
                                : 'Select designation first')
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId'))
                                || self::isContractEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->validationAttribute(fn (callable $get): string => self::isDeputationEmploymentType($get('employeeTypeId'))
                                ? __('Pay Scale Grade in NAVTTC')
                                : __('Pay Scale Grade'))
                            ->validationMessages([
                                'required' => __('The :attribute field is required.'),
                            ]),
                        Select::make('quotaId')
                            ->label('Quota')
                            ->options(function (callable $get): array {
                                $options = HrmsQuota::selectOptions();
                                $selected = $get('quotaId');
                                if (filled($selected)
                                    && ! array_key_exists((int) $selected, $options)
                                    && ! array_key_exists((string) $selected, $options)
                                ) {
                                    $quota = HrmsQuota::query()->find((int) $selected);
                                    if ($quota) {
                                        $options[(int) $quota->id] = (string) $quota->name;
                                    }
                                }

                                return $options;
                            })
                            ->searchable()
                            ->placeholder('Select quota')
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId')))
                            ->validationAttribute(__('Quota'))
                            ->validationMessages([
                                'required' => __('The :attribute field is required.'),
                            ]),
                        self::hrmsDateField('dateOfRetirement', 'Date of Superannuation / Retirement')
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))
                                || self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('previousDepartmentName')
                            ->label('Previous Department Name (In case of through proper channel appointment)')
                            ->placeholder('Enter previous department name')
                            ->maxLength(255)
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))),
                        TextInput::make('previousDesignationWithBps')
                            ->label('Designation in previous department with BPS')
                            ->placeholder('e.g. Assistant Director (BPS-17)')
                            ->maxLength(255)
                            ->visible(fn (callable $get): bool => self::isRegularEmploymentType($get('employeeTypeId'))),

                        // --- Deputation only ---
                        Select::make('initialDeputationPeriodYears')
                            ->label('Initial deputation period (in years)')
                            ->options([
                                1 => '1 year',
                                2 => '2 years',
                                3 => '3 years',
                                4 => '4 years',
                                5 => '5 years',
                            ])
                            ->default(3)
                            ->searchable()
                            ->placeholder('Select period')
                            ->live()
                            ->visible(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                self::syncDeputationDates($set, $get);
                            }),
                        self::hrmsDateField('deputationCompletionDate', 'Date of Completion of deputation period')
                            ->visible(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->disabled()
                            ->dehydrated(),
                        Select::make('firstTimePostingInNavttc')
                            ->label('Whether it is first time posting in NAVTTC?')
                            ->options([
                                'yes' => 'Yes',
                                'no' => 'No',
                            ])
                            ->searchable()
                            ->placeholder('Select first time posting in NAVTTC')
                            ->live()
                            ->visible(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId')))
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                if (($get('firstTimePostingInNavttc') ?? null) !== 'no') {
                                    $set('deputationTermNumber', null);
                                    $set('deputationFileNo', null);
                                }
                            }),
                        Select::make('deputationTermNumber')
                            ->label('Term')
                            ->options([
                                '2nd' => '2nd',
                                '3rd' => '3rd',
                                '4th' => '4th',
                                '5th' => '5th',
                            ])
                            ->searchable()
                            ->placeholder('Select term')
                            ->visible(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId'))
                                && ($get('firstTimePostingInNavttc') ?? null) === 'no')
                            ->required(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId'))
                                && ($get('firstTimePostingInNavttc') ?? null) === 'no'),
                        TextInput::make('deputationFileNo')
                            ->label('File No.')
                            ->placeholder('Enter file number')
                            ->maxLength(100)
                            ->visible(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId'))
                                && ($get('firstTimePostingInNavttc') ?? null) === 'no')
                            ->required(fn (callable $get): bool => self::isDeputationEmploymentType($get('employeeTypeId'))
                                && ($get('firstTimePostingInNavttc') ?? null) === 'no'),

                        // --- Contract (Under PSDP) only ---
                        Select::make('initialContractPeriodMonths')
                            ->label(fn (callable $get): string => self::isContractSpps($get('employeeTypeId'), $get('contractScheme'))
                                ? 'Contract period'
                                : 'Initial Contract period (in months)')
                            ->options(self::monthPeriodOptions(36))
                            ->default(12)
                            ->searchable()
                            ->placeholder('Select period')
                            ->live()
                            ->visible(fn (callable $get): bool => self::isContractEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isContractEmploymentType($get('employeeTypeId')))
                            ->afterStateUpdated(function (callable $set, callable $get): void {
                                self::syncContractDates($set, $get);
                            }),
                        self::hrmsDateField('contractInitialExpiryDate', 'Date of Contract Expiry')
                            ->label(fn (callable $get): string => self::isContractSpps($get('employeeTypeId'), $get('contractScheme'))
                                ? 'Date of Contract Expiry'
                                : 'Date of initial Contract Expiry')
                            ->visible(fn (callable $get): bool => self::isContractEmploymentType($get('employeeTypeId')))
                            ->disabled()
                            ->dehydrated(),

                        // --- Resource Person / Short Term (fixed term in days) ---
                        TextInput::make('resourcePersonTermDays')
                            ->label('Duration (days)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(89)
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn (callable $get): bool => self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->required(fn (callable $get): bool => self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId'))),
                        self::hrmsDateField('resourcePersonExpiryDate', 'Date of Expiry')
                            ->visible(fn (callable $get): bool => self::isResourcePersonEmploymentType($get('employeeTypeId'))
                                || self::isShortTermEmploymentType($get('employeeTypeId')))
                            ->disabled()
                            ->dehydrated(),
                    ])
                    ->columns($cols),

                View::make('filament.resources.hrms.employees.partials.employee-edit-module-sections')
                    ->columnSpanFull()
                    ->visible(fn ($livewire): bool => ! $isCreate($livewire)),

                // Temporarily commented out — restored when full employment fields are ready.
                // Section::make('Employment information')
                //     ->schema(array_merge(
                //         HrmsEmployeeNavttcHierarchyForm::schema(),
                //         HrmsEmployeeLegacyOrgForm::schema(),
                //         self::reportingManagerSchema(),
                //         [
                //             TextInput::make('employeeCode')
                //                 ->label('Employee code')
                //                 ->disabled()
                //                 ->dehydrated()
                //                 ->visible(fn ($livewire) => ! $isCreate($livewire)),
                //             Select::make('employeeTypeId')
                //                 ->label('Employee type')
                //                 ->options(fn (): array => HrmsEmployeeType::formSelectOptions())
                //                 ->default(fn () => HrmsEmployeeType::query()->where('code', 'regular')->value('id'))
                //                 ->searchable()
                //                 ->required()
                //                 ->live()
                //                 ->placeholder('Select employee type')
                //                 ->afterStateUpdated(function (callable $set, callable $get): void {
                //                     self::syncAppointmentTerms($set, $get);
                //                 }),
                //             self::hrmsDateField('joiningDate', 'Joining date', required: true)
                //                 ->live()
                //                 ->afterStateUpdated(function (callable $set, callable $get): void {
                //                     self::syncAppointmentTerms($set, $get);
                //                 }),
                //             TextInput::make('duration')
                //                 ->label('Duration (remaining)')
                //                 ->placeholder('Auto-calculated from Employee type')
                //                 ->maxLength(255)
                //                 ->disabled()
                //                 ->dehydrated(),
                //             self::hrmsDateField('dateOfRetirement', 'End date')
                //                 ->label(fn (callable $get): string => HrmsEmployeeTypeTerms::endDateFieldLabel(
                //                     filled($get('employeeTypeId')) ? (int) $get('employeeTypeId') : null,
                //                 ))
                //                 ->disabled()
                //                 ->dehydrated(),
                //         ],
                //     ))
                //     ->columns($cols),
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

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function stripVirtualFormFields(array $data): array
    {
        unset(
            $data['reportingManagerLabel'],
            $data['reportingManager'],
            // Form-only term inputs — current end is dateOfRetirement; history in appointment_periods.
            $data['deputationExtensionYears'],
            $data['deputationExtendedFrom'],
            $data['deputationExpiryDate'],
            $data['initialContractPeriodMonths'],
            $data['contractInitialExpiryDate'],
            $data['contractExtensionMonths'],
            $data['contractExtendedFrom'],
            $data['contractExpiryDate'],
            $data['resourcePersonTermDays'],
            $data['resourcePersonExpiryDate'],
        );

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

    /**
     * @return array<string, string>
     */
    /**
     * @return array<string, string>
     */
    public static function maritalStatusOptions(): array
    {
        return [
            'single' => 'Single',
            'married' => 'Married',
        ];
    }

    private static function usesProjectDesignations(mixed $employeeTypeId): bool
    {
        return self::isContractEmploymentType($employeeTypeId);
    }

    public static function isRegularEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        return HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->where('code', 'regular')
            ->exists();
    }

    public static function isDeputationEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        return HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->where('code', 'deputation')
            ->exists();
    }

    public static function isContractEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        $code = HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->value('code');

        return HrmsEmployeeTypeCatalog::isContractCode(is_string($code) ? $code : null);
    }

    public static function isResourcePersonEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        return HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->where('code', HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON)
            ->exists();
    }

    public static function isShortTermEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        return HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->where('code', HrmsEmployeeTypeCatalog::CODE_SHORT_TERM)
            ->exists();
    }

    public static function resourcePersonDesignationId(): ?int
    {
        $id = HrmsDesignation::query()
            ->active()
            ->whereNull('projectId')
            ->where(function ($query): void {
                $query
                    ->whereRaw('LOWER(name) = ?', ['resource person'])
                    ->orWhereRaw('LOWER(name) = ?', ['resource persons']);
            })
            ->orderByRaw("CASE WHEN LOWER(name) = 'resource person' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * Default Short Term project when none is selected yet (first active).
     */
    public static function shortTermProjectId(): ?string
    {
        $id = HrmsProject::query()
            ->active()
            ->where('category', HrmsProject::CATEGORY_SHORT_TERM)
            ->orderBy('name')
            ->value('id');

        return $id ? (string) $id : null;
    }

    public static function syncFixedTermDates(callable $set, callable $get): void
    {
        if (! self::isResourcePersonEmploymentType($get('employeeTypeId'))
            && ! self::isShortTermEmploymentType($get('employeeTypeId'))) {
            return;
        }

        if (! filled($get('resourcePersonTermDays') ?? null)) {
            $set('resourcePersonTermDays', 89);
        }

        $joining = self::parseFormDate($get('joiningDate'));
        $days = filled($get('resourcePersonTermDays') ?? null)
            ? (int) $get('resourcePersonTermDays')
            : 89;

        if ($joining && $days > 0) {
            $expiry = $joining->copy()->addDays($days)->format('d-m-Y');
            $set('resourcePersonExpiryDate', $expiry);
            $set('dateOfRetirement', $expiry);
            $set('duration', $days.' days from joining date');
        } else {
            $set('resourcePersonExpiryDate', null);
        }
    }

    public static function isContractPsdp(mixed $employeeTypeId, mixed $contractScheme = null): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        $code = HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->value('code');

        if (HrmsEmployeeTypeCatalog::isContractPsdpCode(is_string($code) ? $code : null)) {
            return true;
        }

        // Legacy single "contract" row + scheme.
        return $code === 'contract' && ($contractScheme ?? null) === 'psdp';
    }

    public static function isContractSpps(mixed $employeeTypeId, mixed $contractScheme = null): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        $code = HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->value('code');

        if (HrmsEmployeeTypeCatalog::isContractSppsCode(is_string($code) ? $code : null)) {
            return true;
        }

        return $code === 'contract' && ($contractScheme ?? null) === 'spps';
    }

    public static function canSelectContractDesignation(callable $get): bool
    {
        if (! self::isContractEmploymentType($get('employeeTypeId'))) {
            return false;
        }

        if (self::isContractSpps($get('employeeTypeId'), $get('contractScheme'))) {
            return true;
        }

        return self::isContractPsdp($get('employeeTypeId'), $get('contractScheme'))
            && filled($get('projectId'));
    }

    public static function contractDesignationPlaceholder(callable $get): string
    {
        if (! filled($get('employeeTypeId'))) {
            return 'Select type of employment first';
        }

        if (self::isShortTermEmploymentType($get('employeeTypeId'))) {
            return filled($get('projectId'))
                ? 'Select designation'
                : 'Select project first';
        }

        if (! self::isContractEmploymentType($get('employeeTypeId'))) {
            return 'Select designation';
        }

        if (! filled($get('contractScheme'))) {
            return 'Select contract type first';
        }

        if (self::isContractPsdp($get('employeeTypeId'), $get('contractScheme'))
            && ! filled($get('projectId'))) {
            return 'Select project first';
        }

        return 'Select designation';
    }

    /**
     * @return array<int, string>
     */
    public static function monthPeriodOptions(int $maxMonths): array
    {
        $options = [];
        for ($month = 1; $month <= $maxMonths; $month++) {
            $options[$month] = $month === 1 ? '1 month' : $month.' months';
        }

        return $options;
    }

    public static function syncPayScaleGradeFromDesignation(callable $set, mixed $designationId): void
    {
        if (! filled($designationId)) {
            $set('payScaleGrade', null);

            return;
        }

        $designation = HrmsDesignation::query()
            ->whereKey((int) $designationId)
            ->first(['id', 'payScaleGrade']);

        if (! $designation) {
            $set('payScaleGrade', null);

            return;
        }

        $grade = filled($designation->payScaleGrade)
            ? (string) $designation->payScaleGrade
            : null;

        $set('payScaleGrade', $grade);
    }

    public static function syncContractDates(callable $set, callable $get): void
    {
        if (! self::isContractEmploymentType($get('employeeTypeId'))) {
            return;
        }

        $joining = self::parseFormDate($get('joiningDate'));
        $months = filled($get('initialContractPeriodMonths') ?? null)
            ? (int) $get('initialContractPeriodMonths')
            : null;

        if ($joining && $months && $months > 0) {
            $initialExpiry = $joining->copy()->addMonths($months);
            $set('contractInitialExpiryDate', $initialExpiry->format('d-m-Y'));
            $set('dateOfRetirement', $initialExpiry->format('d-m-Y'));
        } else {
            $set('contractInitialExpiryDate', null);
        }
    }

    public static function syncDeputationDates(callable $set, callable $get): void
    {
        if (! self::isDeputationEmploymentType($get('employeeTypeId'))) {
            return;
        }

        $joining = self::parseFormDate($get('joiningDate'));
        $years = filled($get('initialDeputationPeriodYears') ?? null)
            ? (int) $get('initialDeputationPeriodYears')
            : null;

        if ($joining && $years && $years > 0) {
            $completion = $joining->copy()->addYears($years);
            $set('deputationCompletionDate', $completion->format('d-m-Y'));
        } else {
            $set('deputationCompletionDate', null);
        }
    }

    public static function syncDeputationSuperannuation(callable $set, callable $get): void
    {
        if (! self::isDeputationEmploymentType($get('employeeTypeId'))) {
            return;
        }

        $dob = self::parseFormDate($get('dateOfBirth'));
        if (! $dob) {
            $set('dateOfRetirement', null);

            return;
        }

        $set('dateOfRetirement', $dob->copy()->addYears(60)->format('d-m-Y'));
    }

    private static function parseFormDate(mixed $value): ?Carbon
    {
        if (! filled($value)) {
            return null;
        }

        try {
            $raw = trim((string) $value);
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $raw)) {
                return Carbon::createFromFormat('d-m-Y', $raw)->startOfDay();
            }

            return Carbon::parse($raw)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<int|string, string>
     */
    /**
     * @return array<int|string, string>
     */
    public static function domicileDistrictOptions(mixed $provinceId): array
    {
        if (! filled($provinceId)) {
            return [];
        }

        return District::query()
            ->where('provinceId', (int) $provinceId)
            ->orderBy('districtName', 'asc')
            ->pluck('districtName', 'districtId')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function yesNoOptions(): array
    {
        return [
            'yes' => 'Yes',
            'no' => 'No',
        ];
    }

    /**
     * Convert UI date (d-m-Y) to storage date (Y-m-d).
     */
    public static function toStorageDate(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $raw = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $raw)->format('Y-m-d');
        } catch (\Throwable) {
            return $raw;
        }
    }

    private static function hrmsDateField(
        string $name,
        string $label,
        bool $required = false,
        ?string $maxDate = null,
        ?string $minDate = null,
    ): TextInput {
        $attributes = [
            'class' => 'hrms-flatpickr-date-input',
        ];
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
            ->extraInputAttributes($attributes, merge: true)
            ->validationAttribute(__($label))
            ->validationMessages([
                'required' => __('The :attribute field is required.'),
            ])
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

    public static function syncAppointmentTerms(callable $set, callable $get): void
    {
        $typeId = $get('employeeTypeId');
        if (! filled($typeId)) {
            return;
        }

        $type = HrmsEmployeeType::query()->find((int) $typeId);
        if (! $type instanceof HrmsEmployeeType) {
            return;
        }

        $terms = HrmsEmployeeTypeTerms::resolve(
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

        // Deputation "Superannuation / Retirement" is from DOB (age 60), not deputation term end.
        if (strcasecmp((string) $type->code, 'deputation') === 0) {
            self::syncDeputationSuperannuation($set, $get);
        }
    }
}
