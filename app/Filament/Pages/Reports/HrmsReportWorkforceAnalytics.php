<?php

declare(strict_types=1);

namespace App\Filament\Pages\Reports;

use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsAttendanceListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Jobs\ExportHrmsEmployeeAnalyticsJob;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeAnalyticsExportService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsAttendanceQueue;
use App\Support\HrmsEmployeeAnalyticsExportStatus;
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
use Illuminate\Support\Facades\Storage;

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

    public bool $analyticsExportInBackground = false;

    public bool $analyticsExportReady = false;

    public bool $analyticsExportFailed = false;

    public string $analyticsExportFormat = '';

    public string $analyticsExportStatusMessage = '';

    public function mount(): void
    {
        $this->selectedExportColumns = HrmsEmployeeReportFilterCatalog::defaultExportColumns();
        $this->openExportSection = '';
        $this->syncEmployeeAnalyticsExportUiState();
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

        if (HrmsEmployeeReportFilterCatalog::isResourcePersonOrSppsFilter($this->appointmentModeFilters)) {
            $rpKeys = HrmsEmployeeReportFilterCatalog::resourcePersonSppsExportColumnKeys();
            $this->selectedExportColumns = array_values(array_unique(array_merge(
                $this->selectedExportColumns,
                $rpKeys,
            )));
            $this->openExportSection = __('Resource Person / SPPS');
        }
    }

    public function selectAllExportColumns(): void
    {
        $this->selectedExportColumns = collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())
            ->pluck('key')
            ->map(static fn (mixed $key): string => (string) $key)
            ->unique()
            ->values()
            ->all();
    }

    public function resetExportColumns(): void
    {
        $this->selectedExportColumns = HrmsEmployeeReportFilterCatalog::defaultExportColumns();
    }

    public function toggleExportColumn(string $key): void
    {
        if (in_array($key, $this->selectedExportColumns, true)) {
            $this->selectedExportColumns = array_values(array_filter(
                $this->selectedExportColumns,
                static fn (string $selected): bool => $selected !== $key,
            ));

            return;
        }

        $this->selectedExportColumns[] = $key;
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
        if ($this->officeType !== HrmsOfficeScope::REGIONAL_OFFICE) {
            $this->orgRegionalOfficeFilters = [];
        }

        if ($this->officeType !== HrmsOfficeScope::SUB_OFFICE) {
            $this->orgSubOfficeFilters = [];
        }

        $this->clearDrillDownSelections();
        $this->dismissExportAndResults();
    }

    public function updatedOrgRegionalOfficeFilters(): void
    {
        $this->clearDrillDownSelections();
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubOfficeFilters(): void
    {
        $this->clearDrillDownSelections();
        $this->dismissExportAndResults();
    }

    public function updatedOrgWingFilters(): void
    {
        $this->orgSectionFilters = [];
        $this->orgSubSection1Filters = [];
        $this->orgSubSection2Filters = [];
        $this->dismissExportAndResults();
    }

    public function updatedOrgSectionFilters(): void
    {
        $this->orgSubSection1Filters = [];
        $this->orgSubSection2Filters = [];
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubSection1Filters(): void
    {
        $this->orgSubSection2Filters = [];
        $this->dismissExportAndResults();
    }

    public function updatedOrgSubSection2Filters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedDesignationFilters(): void
    {
        $this->bpsBandFilters = [];
        $this->dismissExportAndResults();
    }

    public function updatedBpsBandFilters(): void
    {
        $this->dismissExportAndResults();
    }

    public function updatedAppointmentModeFilters(): void
    {
        $this->designationFilters = [];
        $this->bpsBandFilters = [];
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
        $this->appliedOrgRegionalOfficeFilters = $this->officeType === HrmsOfficeScope::REGIONAL_OFFICE
            ? $this->orgRegionalOfficeFilters
            : [];
        $this->appliedOrgSubOfficeFilters = $this->officeType === HrmsOfficeScope::SUB_OFFICE
            ? $this->orgSubOfficeFilters
            : [];
        $this->appliedOrgWingFilters = $this->orgWingFilters;
        $this->appliedOrgSectionFilters = $this->orgSectionFilters;
        $this->appliedOrgSubSection1Filters = $this->orgSubSection1Filters;
        $this->appliedOrgSubSection2Filters = $this->orgSubSection2Filters;
        $this->appliedDesignationFilters = $this->designationFilters;
        $this->appliedBpsBandFilters = $this->bpsBandFilters;
        $this->appliedAppointmentModeFilters = $this->clampAppointmentModeFilters($this->appointmentModeFilters);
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
                'currentPosting.designation',
                'currentPosting.orgRegionalOffice',
                'currentPosting.orgSubOffice',
                'currentPosting.orgWing',
                'currentPosting.orgSection',
                'currentPosting.orgSubSection1',
                'currentPosting.orgSubSection2',
                'postings.designation',
                'postings.orgRegionalOffice',
                'postings.orgSubOffice',
                'postings.orgWing',
                'postings.orgSection',
                'postings.orgSubSection1',
                'postings.orgSubSection2',
                'serviceRecords',
                'appointmentPeriods',
                'transfers.fromOrgRegionalOffice',
                'transfers.fromOrgSubOffice',
                'transfers.fromOrgWing',
                'transfers.fromOrgSection',
                'transfers.fromOrgSubSection1',
                'transfers.fromOrgSubSection2',
                'transfers.fromDesignation',
                'transfers.toOrgRegionalOffice',
                'transfers.toOrgSubOffice',
                'transfers.toOrgWing',
                'transfers.toOrgSection',
                'transfers.toOrgSubSection1',
                'transfers.toOrgSubSection2',
                'transfers.toDesignation',
                'deathCases',
                'disciplinaryActions',
                'deputations.deputationAgainstDesignation',
                'educations.qualification',
                'trainings',
                'documents',
                'houseRequisitions',
                'medicalReimbursements',
                'familyMembers',
                'project',
                'quota',
                'domicileProvince',
                'domicileDistrict',
            ]);

        HrmsAdPortalAccess::constrainEmployeesQuery($query);

        if ($this->appliedOfficeType !== '') {
            HrmsEmployeeReportFilterCatalog::applyOfficeTypeFilter($query, $this->appliedOfficeType);
        }

        $this->applyIdListFilter($query, 'orgRegionalOfficeId', $this->appliedOrgRegionalOfficeFilters);
        $this->applyIdListFilter($query, 'orgSubOfficeId', $this->appliedOrgSubOfficeFilters);
        $this->applyIdListFilter($query, 'orgWingId', $this->appliedOrgWingFilters);
        $this->applyIdListFilter(
            $query,
            'orgSectionId',
            array_map('strval', HrmsEmployeeReportFilterCatalog::expandOrgSectionIds($this->appliedOrgSectionFilters)),
        );
        $this->applyIdListFilter($query, 'orgSubSection1Id', $this->appliedOrgSubSection1Filters);
        $this->applyIdListFilter($query, 'orgSubSection2Id', $this->appliedOrgSubSection2Filters);

        if ($this->appliedDesignationFilters !== []) {
            $ids = HrmsEmployeeReportFilterCatalog::designationIdsFromFilter($this->appliedDesignationFilters);
            if ($ids === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('designationId', $ids);
            }
        }

        if ($this->appliedBpsBandFilters !== []) {
            HrmsEmployeeReportFilterCatalog::applyBpsBandFilters($query, $this->appliedBpsBandFilters);
        }

        if ($this->appliedAppointmentModeFilters !== []) {
            $typeCodes = HrmsEmployeeReportFilterCatalog::employeeTypeCodesForFilter($this->appliedAppointmentModeFilters);
            if ($typeCodes === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('employeeType', fn (Builder $q): Builder => $q->whereIn('code', $typeCodes));
            }
        }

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
     * @param  Builder<HrmsEmployee>  $query
     * @param  list<string>  $values
     */
    protected function applyIdListFilter(Builder $query, string $column, array $values): void
    {
        if ($values === []) {
            return;
        }

        $ids = array_values(array_unique(array_map('intval', array_filter($values, static fn ($v): bool => is_numeric($v)))));
        if ($ids === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->whereIn($column, $ids);
    }

    /**
     * @return LengthAwarePaginator<int, HrmsEmployee>
     */
    public function getEmployeeListRecords(): LengthAwarePaginator
    {
        if (! $this->filtersApplied) {
            return new LengthAwarePaginator([], 0, $this->tableRecordsPerPage, $this->page);
        }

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
            ->tap(fn (Builder $query): Builder => HrmsAdPortalAccess::constrainEmployeesQuery($query))
            ->find($this->detailEmployeeId);
    }

    public function exportCsv(): void
    {
        $this->queueEmployeeAnalyticsExport(HrmsEmployeeAnalyticsExportStatus::FORMAT_CSV);
    }

    public function exportPdf(): void
    {
        $this->queueEmployeeAnalyticsExport(HrmsEmployeeAnalyticsExportStatus::FORMAT_PDF);
    }

    public function printReport(): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $selected = $this->validatedEmployeeAnalyticsExportColumns();
        if ($selected === null) {
            return;
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $exporter = app(HrmsEmployeeAnalyticsExportService::class);
        $filename = $exporter->filename(HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT);
        $storedPath = 'hrms-employee-analytics-exports/'.$userId.'-print-'.uniqid('', true).'.html';
        $absolutePath = Storage::disk('local')->path($storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $exporter->write(
                HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT,
                $absolutePath,
                $this->employeeAnalyticsExportFilters(),
                $selected,
                $userId,
            );
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);
            Notification::make()
                ->title(__('Unable to prepare the print view. Please try again.'))
                ->danger()
                ->send();

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsEmployeeAnalyticsExportStatus::putDownload(
            $userId,
            $token,
            $storedPath,
            $filename,
            HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT,
        );

        $url = route('hrms.employee-analytics.export.download', ['token' => $token]);
        $this->js('window.open('.json_encode($url).', "_blank", "noopener")');
    }

    public function checkEmployeeAnalyticsExportStatus(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            $this->analyticsExportInBackground = false;
            $this->analyticsExportReady = false;
            $this->analyticsExportFailed = false;
            $this->analyticsExportFormat = '';
            $this->analyticsExportStatusMessage = '';

            return;
        }

        $status = HrmsEmployeeAnalyticsExportStatus::get($userId);
        if ($status === null) {
            $this->analyticsExportInBackground = false;
            $this->analyticsExportReady = false;
            $this->analyticsExportFormat = '';
            if (! $this->analyticsExportFailed) {
                $this->analyticsExportStatusMessage = '';
            }

            return;
        }

        $this->analyticsExportFormat = (string) ($status['format'] ?? '');
        $this->analyticsExportStatusMessage = (string) ($status['message'] ?? $this->analyticsExportStatusMessage);

        if (HrmsEmployeeAnalyticsExportStatus::isBusy($userId)) {
            $this->analyticsExportInBackground = true;
            $this->analyticsExportReady = false;
            $this->analyticsExportFailed = false;
            if (($status['status'] ?? '') === HrmsEmployeeAnalyticsExportStatus::QUEUED) {
                HrmsAttendanceQueue::ensureWorker();
            }

            return;
        }

        $this->analyticsExportInBackground = false;

        if (($status['status'] ?? '') === HrmsEmployeeAnalyticsExportStatus::DONE) {
            $alreadyReady = $this->analyticsExportReady;
            $this->analyticsExportReady = true;
            $this->analyticsExportFailed = false;
            if (! $alreadyReady) {
                $this->downloadEmployeeAnalyticsExport();
            }

            return;
        }

        $alreadyFailed = $this->analyticsExportFailed;
        $this->analyticsExportReady = false;
        $this->analyticsExportFailed = true;
        $this->analyticsExportStatusMessage = (string) ($status['message'] ?? __('Employee report export failed. Please try again.'));
        if (! $alreadyFailed) {
            $this->flashEmployeeAnalyticsToast('error', $this->analyticsExportStatusMessage);
        }
    }

    public function dismissEmployeeAnalyticsExportFailure(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId > 0) {
            HrmsEmployeeAnalyticsExportStatus::forget($userId);
        }
        $this->analyticsExportFailed = false;
        $this->analyticsExportStatusMessage = '';
        $this->analyticsExportReady = false;
        $this->analyticsExportInBackground = false;
        $this->analyticsExportFormat = '';
    }

    public function downloadEmployeeAnalyticsExport(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        $status = HrmsEmployeeAnalyticsExportStatus::get($userId);
        if ($status === null || ($status['status'] ?? '') !== HrmsEmployeeAnalyticsExportStatus::DONE) {
            $this->flashEmployeeAnalyticsToast('error', __('The export file is not ready yet. Please wait and try again.'));

            return;
        }

        $relative = (string) ($status['path'] ?? '');
        $filename = (string) ($status['filename'] ?? 'employee-analytics.pdf');
        $format = (string) ($status['format'] ?? HrmsEmployeeAnalyticsExportStatus::FORMAT_PDF);
        $absolute = $relative !== '' ? Storage::disk('local')->path($relative) : '';

        if ($absolute === '' || ! is_file($absolute)) {
            HrmsEmployeeAnalyticsExportStatus::forget($userId);
            $this->analyticsExportReady = false;
            $this->flashEmployeeAnalyticsToast('error', __('The export file could not be found. Please export again.'));

            return;
        }

        $token = bin2hex(random_bytes(16));
        HrmsEmployeeAnalyticsExportStatus::putDownload($userId, $token, $relative, $filename, $format);
        $this->analyticsExportReady = false;
        $this->analyticsExportFormat = '';
        HrmsEmployeeAnalyticsExportStatus::forget($userId);
        $this->flashEmployeeAnalyticsToast(
            'success',
            (string) ($status['message'] ?? __('Employee report export completed. Your download should start automatically.')),
        );

        $url = route('hrms.employee-analytics.export.download', ['token' => $token]);
        if ($format === HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT) {
            $this->js('window.open('.json_encode($url).', "_blank", "noopener")');

            return;
        }

        $this->js('(() => { const link = document.createElement("a"); link.href = '.json_encode($url).'; link.rel = "noopener"; document.body.appendChild(link); link.click(); link.remove(); })()');
    }

    protected function queueEmployeeAnalyticsExport(string $format): void
    {
        abort_unless(Hrms::canDownloadGeneratedExports(), 403);

        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            abort(403);
        }

        $selected = $this->validatedEmployeeAnalyticsExportColumns();
        if ($selected === null) {
            return;
        }

        if (HrmsEmployeeAnalyticsExportStatus::isBusy($userId)) {
            Notification::make()
                ->title(__('An employee report export is already running. Please wait for it to finish.'))
                ->warning()
                ->send();

            return;
        }

        $exporter = app(HrmsEmployeeAnalyticsExportService::class);
        $filename = $exporter->filename($format);
        $ext = $exporter->extension($format);
        $storedPath = 'hrms-employee-analytics-exports/'.$userId.'-'.uniqid('', true).'.'.$ext;

        HrmsEmployeeAnalyticsExportStatus::put($userId, [
            'status' => HrmsEmployeeAnalyticsExportStatus::QUEUED,
            'message' => __('Employee report export is queued.'),
            'filename' => $filename,
            'path' => $storedPath,
            'format' => $format,
            'rows' => 0,
        ]);

        dispatch(new ExportHrmsEmployeeAnalyticsJob(
            $userId,
            $format,
            $this->employeeAnalyticsExportFilters(),
            $selected,
            $storedPath,
            $filename,
        ));
        HrmsAttendanceQueue::ensureWorker();

        $this->analyticsExportInBackground = true;
        $this->analyticsExportReady = false;
        $this->analyticsExportFailed = false;
        $this->analyticsExportFormat = $format;
        $this->analyticsExportStatusMessage = __('Employee report export is queued.');

        $this->flashEmployeeAnalyticsToast(
            'info',
            __('Export started in the background. You can keep using this page; the file will download automatically when it is ready.'),
        );
    }

    /**
     * @return list<string>|null
     */
    protected function validatedEmployeeAnalyticsExportColumns(): ?array
    {
        if (! $this->filtersApplied) {
            Notification::make()
                ->title(__('Run Search before exporting'))
                ->warning()
                ->send();

            return null;
        }

        $selected = array_values(array_filter(
            $this->selectedExportColumns,
            static fn (string $key): bool => collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())
                ->contains(fn (array $col): bool => $col['key'] === $key),
        ));

        if ($selected === []) {
            Notification::make()
                ->title(__('Select at least one column to export'))
                ->warning()
                ->send();

            return null;
        }

        return $selected;
    }

    /**
     * @return array<string, mixed>
     */
    protected function employeeAnalyticsExportFilters(): array
    {
        return [
            'appliedOfficeType' => $this->appliedOfficeType,
            'appliedOrgRegionalOfficeFilters' => $this->appliedOrgRegionalOfficeFilters,
            'appliedOrgSubOfficeFilters' => $this->appliedOrgSubOfficeFilters,
            'appliedOrgWingFilters' => $this->appliedOrgWingFilters,
            'appliedOrgSectionFilters' => $this->appliedOrgSectionFilters,
            'appliedOrgSubSection1Filters' => $this->appliedOrgSubSection1Filters,
            'appliedOrgSubSection2Filters' => $this->appliedOrgSubSection2Filters,
            'appliedDesignationFilters' => $this->appliedDesignationFilters,
            'appliedBpsBandFilters' => $this->appliedBpsBandFilters,
            'appliedAppointmentModeFilters' => $this->appliedAppointmentModeFilters,
            'appliedGenderFilters' => $this->appliedGenderFilters,
            'appliedQualificationFilters' => $this->appliedQualificationFilters,
            'appliedStatusFilters' => $this->appliedStatusFilters,
            'appliedInactiveReasonFilters' => $this->appliedInactiveReasonFilters,
            'postNameFilter' => $this->postNameFilter,
            'bpsBandFilter' => $this->bpsBandFilter,
            'appointmentModeFilter' => $this->appointmentModeFilter,
            'tableSearch' => $this->tableSearch,
            'sortColumn' => $this->sortColumn,
            'sortDirection' => $this->sortDirection ?? 'asc',
        ];
    }

    protected function syncEmployeeAnalyticsExportUiState(): void
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId <= 0) {
            $this->analyticsExportInBackground = false;
            $this->analyticsExportReady = false;
            $this->analyticsExportFailed = false;
            $this->analyticsExportFormat = '';
            $this->analyticsExportStatusMessage = '';

            return;
        }

        $status = HrmsEmployeeAnalyticsExportStatus::get($userId);
        if ($status === null) {
            $this->analyticsExportInBackground = false;
            $this->analyticsExportReady = false;
            $this->analyticsExportFailed = false;
            $this->analyticsExportFormat = '';
            $this->analyticsExportStatusMessage = '';

            return;
        }

        $this->analyticsExportFormat = (string) ($status['format'] ?? '');
        $this->analyticsExportStatusMessage = (string) ($status['message'] ?? '');
        $this->analyticsExportInBackground = HrmsEmployeeAnalyticsExportStatus::isBusy($userId);
        $this->analyticsExportReady = HrmsEmployeeAnalyticsExportStatus::isReady($userId);
        $this->analyticsExportFailed = HrmsEmployeeAnalyticsExportStatus::isFailed($userId);
    }

    protected function hasEmployeeAnalyticsFiltersActive(): bool
    {
        return $this->drillDownActiveCount() > 0;
    }

    /**
     * Drop employment-type codes the current portal cannot manage.
     *
     * @param  list<string>  $filters
     * @return list<string>
     */
    protected function clampAppointmentModeFilters(array $filters): array
    {
        $allowed = HrmsAdPortalAccess::managedEmploymentTypeCodes(auth()->user());
        if ($allowed === null) {
            return array_values(array_map('strval', $filters));
        }

        $allowedLookup = array_fill_keys($allowed, true);

        return array_values(array_filter(
            array_map('strval', $filters),
            static fn (string $code): bool => isset($allowedLookup[$code]),
        ));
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
        $showRegionalOffice = $officeType === HrmsOfficeScope::REGIONAL_OFFICE;
        $showSubOffice = $officeType === HrmsOfficeScope::SUB_OFFICE;

        $regionalOptions = $showRegionalOffice
            ? HrmsEmployeeReportFilterCatalog::orgRegionalOfficeOptions()
            : [];
        $subOfficeOptions = $showSubOffice
            ? HrmsEmployeeReportFilterCatalog::orgSubOfficeOptions()
            : [];

        $wingOptions = $officeType !== ''
            ? HrmsEmployeeReportFilterCatalog::orgWingOptionsForOfficeType(
                $officeType,
                $showRegionalOffice ? $this->orgRegionalOfficeFilters : [],
                $showSubOffice ? $this->orgSubOfficeFilters : [],
            )
            : HrmsEmployeeReportFilterCatalog::orgWingOptions();

        $sectionOptions = HrmsEmployeeReportFilterCatalog::orgSectionOptions($this->orgWingFilters);

        $sectionIdsForCascade = $this->orgSectionFilters !== []
            ? HrmsEmployeeReportFilterCatalog::expandOrgSectionIds($this->orgSectionFilters)
            : [];
        $ddOptions = HrmsEmployeeReportFilterCatalog::orgSubSection1Options(
            $sectionIdsForCascade !== [] ? array_map('strval', $sectionIdsForCascade) : [],
        );
        $adOptions = HrmsEmployeeReportFilterCatalog::orgSubSection2Options($this->orgSubSection1Filters);

        $designationOptions = HrmsEmployeeReportFilterCatalog::designationOptionsForAnalyticsFilters(
            employmentTypeCodes: $this->appointmentModeFilters,
        );

        return [
            'officeTypeOptions' => HrmsOfficeScope::postingDropdownOptions(),
            'orgRegionalOfficeOptions' => $regionalOptions,
            'orgSubOfficeOptions' => $subOfficeOptions,
            'orgWingOptions' => $wingOptions,
            'orgSectionOptions' => $sectionOptions,
            'orgSubSection1Options' => $ddOptions,
            'orgSubSection2Options' => $adOptions,
            'designationOptions' => $designationOptions,
            'bpsBandOptions' => HrmsEmployeeReportFilterCatalog::bpsBandOptions($this->designationFilters),
            'appointmentModeOptions' => HrmsEmployeeReportFilterCatalog::appointmentModeOptions(auth()->user()),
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

    protected function flashEmployeeAnalyticsToast(string $type, string $message): void
    {
        $this->alertType = $type === 'error' ? 'error' : ($type === 'info' ? 'info' : 'success');
        $this->alertMessage = $message;
    }
}
