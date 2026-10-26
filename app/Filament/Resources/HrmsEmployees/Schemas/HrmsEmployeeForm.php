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
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgWing;
use App\Models\Province;
use App\Models\RefGender;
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
                // Edit: Personal + Employment Blade panels live outside Filament Form
                // in edit-hrms-employee.blade.php. Create overrides form() entirely.
                Hidden::make('_hrmsEditFormAnchor')
                    ->dehydrated(false)
                    ->default(null),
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
            'directorId' => $get('directorId'),
            'deputyDirectorId' => $get('deputyDirectorId'),
            'assistantDirectorId' => $get('assistantDirectorId'),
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
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => filled($get('directorId'))
                ? HrmsOrgWing::query()->find($get('orgWingId'))?->name
                : null,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => filled($get('deputyDirectorId'))
                ? HrmsOrgDirector::query()->find($get('directorId'))?->name
                : null,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => filled($get('assistantDirectorId'))
                ? HrmsOrgDeputyDirector::query()->find($get('deputyDirectorId'))?->name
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
            $data['reportingOrgTypeId'],
            $data['reportingSeatId'],
            // Virtual — derived from designation Org Type; not an hrms_employees column.
            $data['roleLevelCode'],
            // Form-only term inputs — current end is dateOfRetirement; Out history is in hrms_deputation_out.
            $data['deputationExtensionYears'],
            $data['deputationExtendedFrom'],
            $data['deputationExpiryDate'],
            $data['parentOfficePayScale'],
            $data['occupationalGroupCtp'],
            $data['initialContractPeriodMonths'],
            $data['contractInitialExpiryDate'],
            $data['contractExtensionMonths'],
            $data['contractExtendedFrom'],
            $data['contractExpiryDate'],
            $data['resourcePersonTermDays'],
            $data['resourcePersonExpiryDate'],
            // Employment-type detail table owned fields.
            $data['quotaId'],
            $data['governmentServiceEntryDate'],
            $data['dateOfRetirement'],
            $data['previousDepartmentName'],
            $data['previousDesignationWithBps'],
            $data['initialDeputationPeriodMonths'],
            $data['deputationCompletionDate'],
            $data['firstTimePostingInNavttc'],
            $data['deputationTermNumber'],
            $data['deputationFileNo'],
            $data['projectId'],
            $data['contractScheme'],
            $data['duration'],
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
    public static function genderOptions(): array
    {
        return RefGender::formSelectOptions();
    }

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

    /**
     * Contract (PSDP) and Short Term — Project Name + project-linked designations.
     * Contract (SPPS) is not project-scoped.
     */
    public static function usesProjectDesignations(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        $code = HrmsEmployeeType::query()
            ->whereKey((int) $employeeTypeId)
            ->value('code');

        return HrmsEmployeeTypeCatalog::usesProjectDesignations(is_string($code) ? $code : null);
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

    /**
     * Extension module / More → Extension: Deputation, Contract (SPPS/PSDP), Short Term only.
     */
    public static function isExtensionEligibleEmploymentType(mixed $employeeTypeId): bool
    {
        return self::isDeputationEmploymentType($employeeTypeId)
            || self::isContractEmploymentType($employeeTypeId)
            || self::isShortTermEmploymentType($employeeTypeId);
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
     * @deprecated Short Term no longer uses projects. Kept for legacy call sites.
     */
    public static function shortTermProjectId(): ?string
    {
        return null;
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

    /**
     * @deprecated Use isContractEmploymentType(). Legacy rows may still use contract_psdp / scheme.
     */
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

        // Legacy single "contract" row + scheme (pre Contract 1 / Contract 2 split).
        return in_array($code, [
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY,
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_2,
        ], true) && ($contractScheme ?? null) === 'psdp';
    }

    /**
     * @deprecated SPPS designations belong to Contract 1. Legacy rows may still use contract_spps / scheme.
     */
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

        return in_array($code, [
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY,
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_1,
        ], true) && ($contractScheme ?? null) === 'spps';
    }

    public static function canSelectContractDesignation(callable $get): bool
    {
        if (self::usesProjectDesignations($get('employeeTypeId'))) {
            return filled($get('projectId'));
        }

        if (! self::isContractEmploymentType($get('employeeTypeId'))) {
            return false;
        }

        return filled($get('employeeTypeId'));
    }

    public static function contractDesignationPlaceholder(callable $get): string
    {
        if (! filled($get('employeeTypeId'))) {
            return 'Select type of employment first';
        }

        if (self::isResourcePersonEmploymentType($get('employeeTypeId'))) {
            return 'Select designation';
        }

        if (self::usesProjectDesignations($get('employeeTypeId')) && ! filled($get('projectId'))) {
            return 'Select project first';
        }

        if (! self::isContractEmploymentType($get('employeeTypeId'))
            && ! self::isShortTermEmploymentType($get('employeeTypeId'))) {
            return 'Select designation';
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

    /**
     * @return array<int, string>
     */
    public static function deputationYearOptions(int $max = 5): array
    {
        $options = [];
        for ($year = 1; $year <= $max; $year++) {
            $options[$year] = $year === 1 ? '1 year' : $year.' years';
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function deputationFirstTimeOptions(): array
    {
        return [
            'yes' => 'Yes',
            'no' => 'No',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function deputationTermOptions(): array
    {
        return [
            '2nd' => '2nd',
            '3rd' => '3rd',
            '4th' => '4th',
            '5th' => '5th',
        ];
    }

    public static function syncPayScaleGradeFromDesignation(callable $set, mixed $designationId): void
    {
        if (! filled($designationId)) {
            $set('payScaleGrade', null);

            return;
        }

        $designation = HrmsDesignation::query()
            ->with('payScale:id,name')
            ->whereKey((int) $designationId)
            ->first(['id', 'payScaleId']);

        if (! $designation) {
            $set('payScaleGrade', null);

            return;
        }

        $grade = $designation->payScaleLabel();

        $set('payScaleGrade', filled($grade) ? (string) $grade : null);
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
        $months = filled($get('initialDeputationPeriodMonths') ?? null)
            ? (int) $get('initialDeputationPeriodMonths')
            : null;

        if ($joining && $months && $months > 0) {
            $completion = $joining->copy()->addMonths($months);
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

        $retirement = HrmsEmployeeTypeTerms::serviceRetirementDate($get('dateOfBirth'));
        $set('dateOfRetirement', $retirement
            ? Carbon::parse($retirement)->format('d-m-Y')
            : null);
    }

    public static function syncDeputationExtensionDates(callable $set, callable $get): void
    {
        if (! self::isDeputationEmploymentType($get('employeeTypeId'))) {
            return;
        }

        $from = self::parseFormDate($get('deputationExtendedFrom'));
        $years = filled($get('deputationExtensionYears') ?? null)
            ? (int) $get('deputationExtensionYears')
            : null;

        if ($from && $years && $years > 0) {
            $set('deputationExpiryDate', $from->copy()->addYears($years)->format('d-m-Y'));
        }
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

        $id = (int) $provinceId;

        return once(fn (): array => District::query()
            ->where('provinceId', $id)
            ->orderBy('districtName', 'asc')
            ->pluck('districtName', 'districtId')
            ->all());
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

    public static function syncAppointmentTerms(callable $set, callable $get, bool $overwriteRetirement = false): void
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

        if (self::isRegularEmploymentType($typeId) || self::isDeputationEmploymentType($typeId)) {
            $ageYears = self::isRegularEmploymentType($typeId)
                ? (int) ($type->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
                : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;
            $retirement = HrmsEmployeeTypeTerms::serviceRetirementDate($get('dateOfBirth'), $ageYears);
            if ($overwriteRetirement || blank($get('dateOfRetirement'))) {
                $set('dateOfRetirement', $retirement
                    ? Carbon::parse($retirement)->format('d-m-Y')
                    : null);
            }
            $set('duration', HrmsEmployeeTypeTerms::remainingUntilLabel($get('dateOfRetirement')) ?? $terms['duration']);

            return;
        }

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
