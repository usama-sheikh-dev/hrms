<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeInactiveReasonOptions;
use App\Models\HrmsInactiveReason;
use App\Support\HrmsEmployeeReportFilterCatalog;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsReportCatalog;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class HrmsReportWorkforceAnalytics extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsAttendanceListFilters;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;

    protected static ?string $title = 'Employee Analytics';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-reports.workforce-analytics';

    public string $officeType = '';

    public string $searchInput = '';

    public ?int $detailEmployeeId = null;

    public bool $showExportColumns = false;

    public bool $filtersApplied = false;

    public string $openExportSection = '';

    /** @var list<string> */
    public array $selectedExportColumns = [];

    /** Location picks (when regional / sub). */
    /** @var list<string> */
    public array $orgRegionalOfficeFilters = [];

    /** @var list<string> */
    public array $orgSubOfficeFilters = [];

    /** Dynamic drill-down checkboxes. */
    /** @var list<string> */
    public array $orgWingFilters = [];

    /** @var list<string> */
    public array $orgSectionFilters = [];

    /** @var list<string> */
    public array $orgSubSection1Filters = [];

    /** @var list<string> */
    public array $orgSubSection2Filters = [];

    /** @var list<string> */
    public array $designationFilters = [];

    /** @var list<string> */
    public array $bpsBandFilters = [];

    public string $postNameFilter = '';

    public string $bpsBandFilter = '';

    public string $appointmentModeFilter = '';

    public string $centreFilter = '';

    public string $genderFilter = '';

    public string $qualificationFilter = '';

    /** @var list<string> */
    public array $appointmentModeFilters = [];

    /** @var list<string> */
    public array $genderFilters = [];

    /** @var list<string> */
    public array $qualificationFilters = [];

    /** @var list<string> */
    public array $statusFilters = [];

    /** @var list<string> */
    public array $inactiveReasonFilters = [];

    /** Applied copies. */
    public string $appliedOfficeType = '';

    /** @var list<string> */
    public array $appliedOrgRegionalOfficeFilters = [];

    /** @var list<string> */
    public array $appliedOrgSubOfficeFilters = [];

    /** @var list<string> */
    public array $appliedOrgWingFilters = [];

    /** @var list<string> */
    public array $appliedOrgSectionFilters = [];

    /** @var list<string> */
    public array $appliedOrgSubSection1Filters = [];

    /** @var list<string> */
    public array $appliedOrgSubSection2Filters = [];

    /** @var list<string> */
    public array $appliedDesignationFilters = [];

    /** @var list<string> */
    public array $appliedBpsBandFilters = [];

    /** @var list<string> */
    public array $appliedAppointmentModeFilters = [];

    /** @var list<string> */
    public array $appliedGenderFilters = [];

    /** @var list<string> */
    public array $appliedQualificationFilters = [];

    /** @var list<string> */
    public array $appliedStatusFilters = [];

    /** @var list<string> */
    public array $appliedInactiveReasonFilters = [];

    public function mount(): void
    {
        $this->selectedExportColumns = HrmsEmployeeReportFilterCatalog::defaultExportColumns();
        $this->openExportSection = '';
    }

    public function toggleExportSection(string $group): void
    {
        $this->openExportSection = $this->openExportSection === $group ? '' : $group;
    }

    public function showFieldsPanel(): void
    {
        $this->showExportColumns = true;
        $this->filtersApplied = false;
        $this->detailEmployeeId = null;
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS;
    }

    public static function canAccess(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read');
    }

    /**
     * Any change on the Employee reports filter card hides export fields + results
     * and clears field selections so the next Show fields starts fresh.
     */
    protected function dismissExportAndResults(): void
    {
        $this->showExportColumns = false;
        $this->filtersApplied = false;
        $this->selectedExportColumns = HrmsEmployeeReportFilterCatalog::defaultExportColumns();
        $this->openExportSection = '';
        $this->detailEmployeeId = null;
    }

    public function updatedOfficeType(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgRegionalOfficeFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubOfficeFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgWingFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgSectionFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubSection1Filters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubSection2Filters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedDesignationFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedBpsBandFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedAppointmentModeFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedStatusFilters(): void
    {
        if (! in_array('inactive', $this->statusFilters, true)) {
            $this->inactiveReasonFilters = [];
        }

        $this->dismissExportAndResults();
    }

    public function updatedInactiveReasonFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedQualificationFilters(): void
    {
        $this->dismissExportAndResults();
    }

    protected function clearDrillDownSelections(): void
    {
        $this->orgWingFilters = [];
        $this->orgSectionFilters = [];
        $this->orgSubSection1Filters = [];
        $this->orgSubSection2Filters = [];
    }

    protected function clearFieldSelections(): void
    {
        $this->designationFilters = [];
        $this->bpsBandFilters = [];
        $this->appointmentModeFilters = [];
        $this->genderFilters = [];
        $this->qualificationFilters = [];
        $this->statusFilters = [];
        $this->inactiveReasonFilters = [];
        $this->statusFilter = '';
    }

    protected function clearHierarchyChildrenFrom(string $level): void
    {
        if ($level === 'wing') {
            $this->orgWingFilters = [];
            $this->orgSectionFilters = [];
            $this->orgSubSection1Filters = [];
            $this->orgSubSection2Filters = [];

            return;
        }

        if ($level === 'section') {
            $this->orgSectionFilters = [];
            $this->orgSubSection1Filters = [];
            $this->orgSubSection2Filters = [];

            return;
        }

        if ($level === 'dd') {
            $this->orgSubSection1Filters = [];
            $this->orgSubSection2Filters = [];
        }
    }

    public function applyFilters(): void
    {
        if (! $this->showExportColumns) {
            Notification::make()
                ->title(__('Click Show fields first to choose export columns'))
                ->warning()
                ->send();

            return;
        }

        if ($this->selectedExportColumns === []) {
            Notification::make()
                ->title(__('Select at least one export column'))
                ->warning()
                ->send();

            return;
        }

        $this->tableSearch = trim($this->searchInput);
        $this->appliedOfficeType = $this->officeType;
        $this->appliedOrgRegionalOfficeFilters = $this->orgRegionalOfficeFilters;
        $this->appliedOrgSubOfficeFilters = $this->orgSubOfficeFilters;
        $this->appliedOrgWingFilters = $this->orgWingFilters;
        $this->appliedOrgSectionFilters = $this->orgSectionFilters;
        $this->appliedOrgSubSection1Filters = $this->orgSubSection1Filters;
        $this->appliedOrgSubSection2Filters = $this->orgSubSection2Filters;
        $this->appliedDesignationFilters = $this->designationFilters;
        $this->appliedBpsBandFilters = $this->bpsBandFilters;
        $this->appliedAppointmentModeFilters = $this->appointmentModeFilters;
        $this->appliedGenderFilters = $this->genderFilters;
        $this->appliedQualificationFilters = $this->qualificationFilters;
        $this->appliedStatusFilters = $this->statusFilters;
        $this->appliedInactiveReasonFilters = in_array('inactive', $this->statusFilters, true)
            ? $this->inactiveReasonFilters
            : [];
        $this->filtersApplied = true;
        $this->detailEmployeeId = null;
        $this->page = 1;
    }

    public function hideFieldsPanel(): void
    {
        $this->dismissExportAndResults();
    }

    public function toggleExportColumnsPanel(): void
    {
        if ($this->showExportColumns) {
            $this->hideFieldsPanel();
        } else {
            $this->showFieldsPanel();
        }
    }

    public function resetFilters(): void
    {
        $this->officeType = '';
        $this->searchInput = '';
        $this->tableSearch = '';
        $this->orgRegionalOfficeFilters = [];
        $this->orgSubOfficeFilters = [];
        $this->clearDrillDownSelections();
        $this->designationFilters = [];
        $this->bpsBandFilters = [];
        $this->appointmentModeFilters = [];
        $this->genderFilters = [];
        $this->qualificationFilters = [];
        $this->statusFilters = [];
        $this->inactiveReasonFilters = [];
        $this->statusFilter = '';
        $this->appliedOfficeType = '';
        $this->appliedOrgRegionalOfficeFilters = [];
        $this->appliedOrgSubOfficeFilters = [];
        $this->appliedOrgWingFilters = [];
        $this->appliedOrgSectionFilters = [];
        $this->appliedOrgSubSection1Filters = [];
        $this->appliedOrgSubSection2Filters = [];
        $this->appliedDesignationFilters = [];
        $this->appliedBpsBandFilters = [];
        $this->appliedAppointmentModeFilters = [];
        $this->appliedGenderFilters = [];
        $this->appliedQualificationFilters = [];
        $this->appliedStatusFilters = [];
        $this->appliedInactiveReasonFilters = [];
        $this->selectedExportColumns = HrmsEmployeeReportFilterCatalog::defaultExportColumns();
        $this->filtersApplied = false;
        $this->showExportColumns = false;
        $this->resetAttendanceListFilters();
        $this->postNameFilter = '';
        $this->bpsBandFilter = '';
        $this->appointmentModeFilter = '';
        $this->centreFilter = '';
        $this->genderFilter = '';
        $this->qualificationFilter = '';
        $this->detailEmployeeId = null;
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function toggleCheckbox(string $property, string $value): void
    {
        if (! property_exists($this, $property) || ! is_array($this->{$property})) {
            return;
        }

        /** @var list<string> $current */
        $current = $this->{$property};
        if (in_array($value, $current, true)) {
            $this->{$property} = array_values(array_filter(
                $current,
                static fn (string $item): bool => $item !== $value,
            ));
        } else {
            $current[] = $value;
            $this->{$property} = $current;
        }

        match ($property) {
            'orgRegionalOfficeFilters' => $this->updatedOrgRegionalOfficeFilters(),
            'orgSubOfficeFilters' => $this->updatedOrgSubOfficeFilters(),
            'orgWingFilters' => $this->updatedOrgWingFilters(),
            'orgSectionFilters' => $this->updatedOrgSectionFilters(),
            'orgSubSection1Filters' => $this->updatedOrgSubSection1Filters(),
            default => null,
        };
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    protected function employeeListQuery(): Builder
    {
        $query = HrmsEmployee::query()
            ->with(['employeeType', 'designation', 'orgRegionalOffice', 'hrQualification']);

        HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query);

        if ($this->postNameFilter !== '') {
            $designationIds = HrmsEmployeeReportFilterCatalog::designationIdsMatchingPosts([$this->postNameFilter]);

            $query->where(function (Builder $q) use ($designationIds): void {
                if ($designationIds !== []) {
                    $q->whereIn('designationId', $designationIds);
                } else {
                    $q->whereRaw('0 = 1');
                }
            });
        }

        if ($this->bpsBandFilter !== '') {
            HrmsEmployeeReportFilterCatalog::applyBpsBandFilters($query, [$this->bpsBandFilter]);
        }

        if ($this->appointmentModeFilter !== '') {
            $typeCodes = HrmsEmployeeReportFilterCatalog::employeeTypeCodesForFilter([$this->appointmentModeFilter]);

            if ($typeCodes === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('employeeType', fn (Builder $q): Builder => $q->whereIn('code', $typeCodes));
            }
        }

        if ($this->appliedGenderFilters !== []) {
            $genders = array_map(
                static fn (string $g): string => strtolower(trim($g)),
                $this->appliedGenderFilters,
            );
            $query->whereIn('gender', $genders);
        }

        if ($this->appliedQualificationFilters !== []) {
            $query->whereIn('qualificationId', array_map('intval', $this->appliedQualificationFilters));
        }

        if ($this->appliedStatusFilters !== []) {
            $query->where(function (Builder $outer): void {
                foreach ($this->appliedStatusFilters as $status) {
                    if ($status === 'active') {
                        $outer->orWhere(fn (Builder $q): Builder => $q->active());
                    } elseif ($status === 'inactive') {
                        $outer->orWhere(function (Builder $q): void {
                            $q->where('isActive', false)->orWhere('status', 'inactive');
                        });
                    }
                }
            });
        }

        if ($this->appliedInactiveReasonFilters !== []) {
            $knownLabels = HrmsEmployeeInactiveReasonOptions::knownStoredLabels();
            $matchLabels = [];
            $includeOther = false;

            foreach ($this->appliedInactiveReasonFilters as $reasonId) {
                if (HrmsEmployeeInactiveReasonOptions::requiresOtherDetail($reasonId)) {
                    $includeOther = true;

                    continue;
                }

                if (HrmsEmployeeInactiveReasonOptions::isValidId($reasonId)) {
                    $matchLabels[] = HrmsEmployeeInactiveReasonOptions::label($reasonId);
                }
            }

            $query->where(function (Builder $outer) use ($matchLabels, $includeOther, $knownLabels): void {
                if ($matchLabels !== []) {
                    $outer->orWhereIn('inactiveReason', $matchLabels);
                }

                if ($includeOther) {
                    $outer->orWhere(function (Builder $q) use ($knownLabels): void {
                        $q->whereNotNull('inactiveReason')
                            ->where('inactiveReason', '!=', '')
                            ->whereNotIn('inactiveReason', $knownLabels);
                    });
                }
            });
        }

        if ($this->tableSearch !== '') {
            $search = '%'.$this->tableSearch.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('fullName', 'LIKE', $search)
                    ->orWhere('employeeCode', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search);
            });
        }

        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($this->sortColumn === 'employee') {
            $query->orderBy($table.'.fullName', $dir);
        } elseif ($this->sortColumn === 'employeeCode') {
            $query->orderBy($table.'.employeeCode', $dir);
        } elseif ($this->sortColumn === 'status') {
            $query->orderBy($table.'.status', $dir);
        } elseif ($this->sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_desig_sort', 'emp_desig_sort.id', '=', $table.'.designationId')
                ->orderBy('emp_desig_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($this->sortColumn === 'employmentType') {
            $query->leftJoin('hrms_employee_types as emp_type_sort', 'emp_type_sort.id', '=', $table.'.employeeTypeId')
                ->orderBy('emp_type_sort.name', $dir)
                ->select($table.'.*');
        } else {
            $query->orderBy($table.'.fullName');
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getEmployeeListRecords(): LengthAwarePaginator
    {
        return $this->employeeListQuery()
            ->paginate($this->tableRecordsPerPage, ['*'], 'page', $this->page);
    }

    public function updatedTableSearch(): void
    {
        $this->detailEmployeeId = null;
        $this->page = 1;
    }

    public function updatedPostNameFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedBpsBandFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedAppointmentModeFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedCentreFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedGenderFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    public function updatedQualificationFilter(): void
    {
        $this->onEmployeeAnalyticsFilterChanged();
    }

    protected function onEmployeeAnalyticsFilterChanged(): void
    {
        $this->detailEmployeeId = null;
        $this->page = 1;
    }

    public function openEmployeeDetail(int $employeeId): void
    {
        $this->detailEmployeeId = $employeeId;
    }

    public function closeEmployeeDetail(): void
    {
        $this->detailEmployeeId = null;
    }

    public function getDetailEmployee(): ?HrmsEmployee
    {
        if ($this->detailEmployeeId === null) {
            return null;
        }

        return HrmsEmployee::query()
            ->with([
                'employeeType',
                'designation',
                'hrQualification',
                'orgHead',
                'orgRegionalOffice',
                'orgSubOffice',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
            ])
            ->tap(fn (Builder $query): Builder => HrmsAdPortalAccess::constrainEmployeesQueryByHierarchy($query))
            ->find($this->detailEmployeeId);
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->employeeListQuery()->get()->map(fn (HrmsEmployee $employee): array => [
            $employee->employeeCode,
            $employee->full_name,
            HrmsEmployeeReportFilterCatalog::centreLabel($employee),
            $employee->designation?->name ?? '',
            HrmsEmployeeReportFilterCatalog::bpsLabel($employee),
            HrmsEmployeeReportFilterCatalog::appointmentModeLabel($employee),
            $employee->employeeType?->name ?? '',
            ucfirst((string) $employee->status),
            $employee->email ?? '',
        ])->all();

        return $this->downloadCsv(
            'employee-analytics-'.now()->format('Y-m-d').'.csv',
            [
                __('Employee Code'),
                __('Employee'),
                __('Centre'),
                __('Designation'),
                __('BPS'),
                __('Mode of appointment'),
                __('Employment type'),
                __('Status'),
                __('Email'),
            ],
            $rows,
        );
    }

    protected function hasEmployeeAnalyticsFiltersActive(): bool
    {
        return $this->drillDownActiveCount() > 0;
    }

    protected function drillDownActiveCount(): int
    {
        return count($this->orgRegionalOfficeFilters)
            + count($this->orgSubOfficeFilters)
            + count($this->orgWingFilters)
            + count($this->orgSectionFilters)
            + count($this->orgSubSection1Filters)
            + count($this->orgSubSection2Filters)
            + count($this->designationFilters)
            + count($this->bpsBandFilters)
            + count($this->appointmentModeFilters)
            + count($this->genderFilters)
            + count($this->qualificationFilters)
            + count($this->statusFilters)
            + count($this->inactiveReasonFilters)
            + (filled($this->officeType) ? 1 : 0);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $officeType = $this->officeType;

        // All filters visible at once — options stay independent (any combination works).
        $regionalOptions = HrmsEmployeeReportFilterCatalog::orgRegionalOfficeOptions();
        $subOfficeOptions = HrmsEmployeeReportFilterCatalog::orgSubOfficeOptions();

        $wingOptions = $officeType !== ''
            ? HrmsEmployeeReportFilterCatalog::orgWingOptionsForOfficeType(
                $officeType,
                $this->orgRegionalOfficeFilters,
                $this->orgSubOfficeFilters,
            )
            : HrmsEmployeeReportFilterCatalog::orgWingOptions();

        $sectionOptions = HrmsEmployeeReportFilterCatalog::orgSectionOptions();
        $ddOptions = HrmsEmployeeReportFilterCatalog::orgSubSection1Options();
        $adOptions = HrmsEmployeeReportFilterCatalog::orgSubSection2Options();
        $designationOptions = HrmsEmployeeReportFilterCatalog::designationOptions();

        return [
            'officeTypeOptions' => HrmsOfficeScope::postingDropdownOptions(),
            'orgRegionalOfficeOptions' => $regionalOptions,
            'orgSubOfficeOptions' => $subOfficeOptions,
            'orgWingOptions' => $wingOptions,
            'orgSectionOptions' => $sectionOptions,
            'orgSubSection1Options' => $ddOptions,
            'orgSubSection2Options' => $adOptions,
            'designationOptions' => $designationOptions,
            'bpsBandOptions' => HrmsEmployeeReportFilterCatalog::bpsBandOptions(),
            'appointmentModeOptions' => HrmsEmployeeReportFilterCatalog::appointmentModeOptions(),
            'genderCheckboxOptions' => [],
            'qualificationOptions' => HrmsEmployeeReportFilterCatalog::qualificationOptions(),
            'statusCheckboxOptions' => array_values(array_filter(
                HrmsEmployeeReportFilterCatalog::statusOptions(),
                static fn (array $opt): bool => $opt['id'] !== '',
            )),
            'inactiveReasonCheckboxOptions' => HrmsInactiveReason::checkboxOptions(),
            'exportColumnCatalog' => HrmsEmployeeReportFilterCatalog::exportColumnCatalog(),
            'drillDownActiveCount' => $this->drillDownActiveCount(),
        ];
    }
}
