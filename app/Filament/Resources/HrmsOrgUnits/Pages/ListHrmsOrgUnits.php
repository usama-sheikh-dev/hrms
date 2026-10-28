<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Models\HrmsOrgSubOffice;
use App\Support\Hrms;
use App\Support\HrmsAssistantDirectorSeatCapacity;
use App\Support\HrmsDeputyDirectorSeatCapacity;
use App\Support\HrmsDirectorSeatCapacity;
use App\Support\HrmsHeadSeatCapacity;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsWingSeatCapacity;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Pagination\LengthAwarePaginator;
class ListHrmsOrgUnits extends ListRecords
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use ResolvesHrmsOrgUnitLevelResource;

    protected static string $resource = HrmsOrgWingResource::class;

    protected string $view = 'filament.resources.hrms.orgunits.list-hrms-org-units';

    public string $orgLevel = HrmsOrganogram::LEVEL_WING;

    public string $listSearch = '';

    public ?string $sortColumn = 'id';

    public ?string $sortDirection = 'desc';

    public int $page = 1;

    public string $statusFilter = 'all';

    public string $officeScopeFilter = 'all';

    public string $alertType = '';

    public string $alertMessage = '';

    public function mount(): void
    {
        /** @var class-string<HrmsOrgUnitResource> $resourceClass */
        $resourceClass = static::getResource();
        $this->orgLevel = $resourceClass::organogramLevel();

        // Legacy per-level list URLs → single Organization hub with tabs.
        if (! $this->usesOrganizationTabs()
            && in_array($this->orgLevel, HrmsOrganogram::sidebarLevels(), true)
            && class_exists(\App\Filament\Resources\HrmsOrgUnits\HrmsOrganizationResource::class)
        ) {
            $this->redirect(
                \App\Filament\Resources\HrmsOrgUnits\HrmsOrganizationResource::getUrl('index', [
                    'tab' => HrmsOrganogram::urlSlugForLevel($this->orgLevel),
                ]),
                navigate: true,
            );

            return;
        }

        if (HrmsOrganogram::isNestedLevel($this->orgLevel) && ! $this->usesOrganizationTabs()) {
            HrmsOrganogram::assertNestedParentScope($this->orgLevel);
        }

        parent::mount();

        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        // Do not clear activeTab on the Organization hub — Filament binds it to ?tab=.
        if (! $this->usesOrganizationTabs()) {
            $this->activeTab = null;
        }
        $this->isTableReordering = false;

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }
        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('error');
            session()->forget('error');
        }
    }

    protected function usesOrganizationTabs(): bool
    {
        return false;
    }

    /**
     * Map a Visit-style tab slug (head, wings, directors, …) onto orgLevel.
     */
    protected function applyTabToOrgLevel(mixed $tab): void
    {
        $slug = is_string($tab) ? trim($tab) : '';
        if ($slug === '') {
            $this->orgLevel = HrmsOrganogram::LEVEL_HEAD;

            return;
        }

        $level = HrmsOrganogram::levelFromUrlSlug($slug);
        if ($level === null || ! in_array($level, HrmsOrganogram::sidebarLevels(), true)) {
            $this->orgLevel = HrmsOrganogram::LEVEL_HEAD;

            return;
        }

        $this->orgLevel = $level;
    }

    /**
     * Switch Organization hub tab (Visit Details setActiveStep pattern).
     */
    public function setActiveOrgLevel(string $tabSlug): void
    {
        if (! $this->usesOrganizationTabs()) {
            return;
        }

        $level = HrmsOrganogram::levelFromUrlSlug($tabSlug);
        if ($level === null || ! in_array($level, HrmsOrganogram::sidebarLevels(), true)) {
            return;
        }

        if ($this->orgLevel === $level) {
            return;
        }

        $this->orgLevel = $level;
        $this->activeTab = HrmsOrganogram::urlSlugForLevel($level);

        $this->listSearch = '';
        $this->statusFilter = 'all';
        $this->officeScopeFilter = 'all';
        $this->sortColumn = 'id';
        $this->sortDirection = 'desc';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function getTitle(): string|Htmlable
    {
        if ($this->usesOrganizationTabs()) {
            return __('Organization');
        }

        return HrmsOrganogram::LEVEL_LABELS[$this->orgLevel] ?? 'Organogram';
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function content(Schema $schema): Schema
    {
        return $schema;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        if (HrmsOrganogram::usesTierTables() && HrmsOrganogram::queryForLevel($this->orgLevel)) {
            return $this->getTierTableRecords();
        }

        return new LengthAwarePaginator([], 0, max(1, (int) $this->tableRecordsPerPage), max(1, $this->page));
    }

    protected function getTierTableRecords(): LengthAwarePaginator
    {
        $query = HrmsOrganogram::queryForLevel($this->orgLevel);
        $table = $query->getModel()->getTable();

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            HrmsOrganogram::applyTierWingListScope($query);
        }

        if ($this->statusFilter === 'active') {
            $query->where($table.'.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where($table.'.status', 'inactive');
        }

        if (HrmsOrganogram::usesOfficeScope($this->orgLevel)
            && $this->officeScopeFilter !== 'all'
            && in_array($this->officeScopeFilter, HrmsOfficeScope::values(), true)
            && \Illuminate\Support\Facades\Schema::hasColumn($table, 'officeId')) {
            HrmsOfficeScope::constrainQueryToType($query, $this->officeScopeFilter, $table.'.officeId');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search, $table): void {
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'name')) {
                    $q->where($table.'.name', 'LIKE', $search);
                }

                if ($this->usesDesignationDepartmentListing()) {
                    $q->orWhereExists(function ($sub) use ($search, $table): void {
                        $sub->selectRaw('1')
                            ->from($table.' as t')
                            ->leftJoin('hrms_designations as d', 'd.id', '=', 't.designationId')
                            ->leftJoin('hrms_org_departements as dep', 'dep.id', '=', 't.departmentId')
                            ->whereColumn('t.id', $table.'.id')
                            ->where(function ($names) use ($search): void {
                                $names->where('d.name', 'LIKE', $search)
                                    ->orWhere('dep.name', 'LIKE', $search);
                            });
                    });
                }
            });
        }

        $with = match ($this->orgLevel) {
            HrmsOrganogram::LEVEL_HEAD,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => ['designation:id,name', 'department:id,name'],
            HrmsOrganogram::LEVEL_SUB_OFFICE => ['regionalOffice:id,name'],
            default => [],
        };
        if ($with !== []) {
            $query->with($with);
        }

        $this->applyTierListSorting($query, $table);

        $paginator = $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );

        if ($this->usesDesignationDepartmentListing()) {
            $paginator->setCollection(
                $paginator->getCollection()->map(function ($row) {
                    $row->setAttribute(
                        'listDesignationName',
                        filled($row->designation?->name) ? (string) $row->designation->name : null,
                    );
                    $row->setAttribute(
                        'listDepartmentName',
                        filled($row->department?->name) ? (string) $row->department->name : null,
                    );
                    // Blade still reads parent->name for RO/SO parent column.
                    if ($row instanceof HrmsOrgSubOffice && $row->relationLoaded('regionalOffice')) {
                        $row->setRelation('parent', $row->regionalOffice);
                    }

                    return $row;
                })
            );
        } elseif ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $paginator->setCollection(
                $paginator->getCollection()->map(function ($row) {
                    if ($row->relationLoaded('regionalOffice')) {
                        $row->setRelation('parent', $row->regionalOffice);
                    }

                    return $row;
                })
            );
        }

        return $paginator;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    protected function applyTierListSorting($query, string $table): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $sortColumn = $this->sortColumn;

        if ($sortColumn === 'parentName' && $this->orgLevel === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $query->orderByRaw(
                '(select p.name from hrms_org_regional_offices as p where p.id = '.$table.'.regionalOfficeId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'officeType' && \Illuminate\Support\Facades\Schema::hasColumn($table, 'officeId')) {
            $query->orderByRaw(
                '(select o.sortOrder from hrms_offices as o where o.id = '.$table.'.officeId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'designation' && $this->usesDesignationDepartmentListing()) {
            $query->orderByRaw(
                '(select d.name from hrms_designations as d where d.id = '.$table.'.designationId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'department' && $this->usesDesignationDepartmentListing()) {
            $query->orderByRaw(
                '(select dep.name from hrms_org_departements as dep where dep.id = '.$table.'.departmentId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'name' && \Illuminate\Support\Facades\Schema::hasColumn($table, 'name')) {
            $query->orderBy($table.'.name', $dir)->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'status') {
            $query->orderBy($table.'.status', $dir)->orderBy($table.'.id', $dir);

            return;
        }

        $query->orderBy($table.'.id', $dir);
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = in_array($column, ['createdAt', 'id'], true) ? 'desc' : 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        if ($this->sortColumn === $column) {
            return $this->sortDirection;
        }

        return null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedStatusFilter(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function updatedOfficeScopeFilter(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = 'id';
        $this->sortDirection = 'desc';
        $this->statusFilter = 'all';
        $this->officeScopeFilter = 'all';
        $this->page = 1;
        $this->dispatchFiltersReset();
    }

    public function deleteOrgUnit(int $orgUnitId): void
    {
        $unit = HrmsOrganogram::queryForLevel($this->orgLevel)?->find($orgUnitId);

        if (! $unit) {
            $this->alertType = 'error';
            $this->alertMessage = 'Organogram unit not found.';

            return;
        }

        if (! HrmsOrgUnitResource::canDelete($unit)) {
            $this->alertType = 'error';
            if (\App\Support\HrmsOrganogram::isCanonicalWing($unit)) {
                $this->alertMessage = 'The four HQ directorate wings cannot be removed.';
            } elseif ($unit->hasActiveChildren()) {
                $this->alertMessage = 'Remove or deactivate child units before removing this wing.';
            } else {
                $this->alertMessage = 'You do not have permission to remove this unit.';
            }

            return;
        }

        $name = $unit->name;
        $unit->delete();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked inactive.'
            : 'Organogram unit has been marked inactive.';
        $this->page = 1;
    }

    public function activateOrgUnit(int $orgUnitId): void
    {
        $unit = HrmsOrganogram::queryForLevel($this->orgLevel)?->find($orgUnitId);

        if (! $unit) {
            $this->alertType = 'error';
            $this->alertMessage = 'Organogram unit not found.';

            return;
        }

        if (! HrmsOrgUnitResource::canEnable($unit)) {
            $this->alertType = 'error';
            if ($unit->status !== 'inactive') {
                $this->alertMessage = 'This unit is already active.';
            } elseif (($parentTier = HrmsOrganogram::parentTierRecord($unit)) && $parentTier->status !== 'active') {
                $parentLevel = HrmsOrganogram::levelForRecord($parentTier);
                $parentLabel = ($parentLevel !== null ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? null) : null) ?? 'parent';
                $this->alertMessage = 'Activate the '.$parentLabel.' first before activating this unit.';
            } else {
                $this->alertMessage = 'You do not have permission to activate this unit.';
            }

            return;
        }

        $name = $unit->name;
        $unit->status = 'active';
        $unit->save();

        $this->alertType = 'success';
        $this->alertMessage = filled($name)
            ? $name.' has been marked active.'
            : 'Organogram unit has been marked active.';
        $this->page = 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $levelLabel = HrmsOrganogram::LEVEL_LABELS[$this->orgLevel] ?? 'Organogram';
        $singular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->orgLevel] ?? 'Unit';
        $canCreate = HrmsOrganogram::canCreateAtLevel($this->orgLevel)
            && HrmsOrgUnitResource::canCreate();

        if ($canCreate
            && $this->orgLevel === HrmsOrganogram::LEVEL_HEAD
            && ! HrmsHeadSeatCapacity::hasAnyCreatableSeat()) {
            $canCreate = false;
        }

        if ($canCreate
            && $this->orgLevel === HrmsOrganogram::LEVEL_WING
            && ! HrmsWingSeatCapacity::hasAnyCreatableSeat()) {
            $canCreate = false;
        }

        if ($canCreate
            && $this->orgLevel === HrmsOrganogram::LEVEL_SECTION
            && ! HrmsDirectorSeatCapacity::hasAnyCreatableSeat()) {
            $canCreate = false;
        }

        if ($canCreate
            && $this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1
            && ! HrmsDeputyDirectorSeatCapacity::hasAnyCreatableSeat()) {
            $canCreate = false;
        }

        if ($canCreate
            && $this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2
            && ! HrmsAssistantDirectorSeatCapacity::hasAnyCreatableSeat()) {
            $canCreate = false;
        }

        $parentLevel = HrmsOrganogram::parentLevelFor($this->orgLevel);
        $usesOfficeScope = HrmsOrganogram::usesOfficeScope($this->orgLevel);
        $showDesignationDepartmentListing = $this->usesDesignationDepartmentListing();

        $organizationTabs = $this->usesOrganizationTabs();
        $organizationTabLevels = [];
        if ($organizationTabs) {
            $tabIcons = [
                HrmsOrganogram::LEVEL_HEAD => 'ri-vip-crown-line',
                HrmsOrganogram::LEVEL_WING => 'ri-building-4-line',
                HrmsOrganogram::LEVEL_SECTION => 'ri-briefcase-4-line',
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'ri-team-line',
                HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'ri-user-add-line',
            ];
            foreach (HrmsOrganogram::sidebarLevels() as $level) {
                $organizationTabLevels[] = [
                    'level' => $level,
                    'slug' => HrmsOrganogram::urlSlugForLevel($level),
                    'label' => HrmsOrganogram::LEVEL_LABELS[$level] ?? $level,
                    'icon' => $tabIcons[$level] ?? 'ri-organization-chart',
                ];
            }
        }

        return [
            'orgLevel' => $this->orgLevel,
            'breadcrumbLabel' => $organizationTabs ? __('Organization') : $levelLabel,
            'boxTitle' => HrmsOrganogram::listBoxTitle($levelLabel),
            'createLabel' => 'Create '.HrmsOrganogram::createButtonLabel($this->orgLevel),
            'createUrl' => $canCreate
                ? HrmsOrganogram::resourceClassForLevel($this->orgLevel)::getUrl(
                    'create',
                    $organizationTabs ? [] : HrmsOrganogram::routeParametersFromRequest()
                )
                : null,
            'parentColumnLabel' => $this->parentColumnLabelForLevel($parentLevel),
            'showOfficeTypeColumn' => $usesOfficeScope,
            'showHeadListingColumns' => $showDesignationDepartmentListing,
            'officeScopeFilterOptions' => collect(HrmsOfficeScope::organogramDropdownOptions())
                ->prepend(['id' => 'all', 'name' => __('All Office Types')])
                ->all(),
            'tableColspan' => $this->tableColumnCount(),
            'showActionsColumn' => $this->showActionsColumnForList(),
            'organizationTabs' => $organizationTabs,
            'organizationTabLevels' => $organizationTabLevels,
            'activeOrganizationTabSlug' => HrmsOrganogram::urlSlugForLevel($this->orgLevel),
            'headSeatsAtCapacity' => (
                ($this->orgLevel === HrmsOrganogram::LEVEL_HEAD && ! HrmsHeadSeatCapacity::hasAnyCreatableSeat())
                || ($this->orgLevel === HrmsOrganogram::LEVEL_WING && ! HrmsWingSeatCapacity::hasAnyCreatableSeat())
                || ($this->orgLevel === HrmsOrganogram::LEVEL_SECTION && ! HrmsDirectorSeatCapacity::hasAnyCreatableSeat())
                || ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1 && ! HrmsDeputyDirectorSeatCapacity::hasAnyCreatableSeat())
                || ($this->orgLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2 && ! HrmsAssistantDirectorSeatCapacity::hasAnyCreatableSeat())
            )
                && HrmsOrgUnitResource::canCreate()
                && HrmsOrganogram::canCreateAtLevel($this->orgLevel),
        ];
    }

    private function usesDesignationDepartmentListing(): bool
    {
        return in_array($this->orgLevel, [
            HrmsOrganogram::LEVEL_HEAD,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true);
    }

    private function parentColumnLabelForLevel(?string $parentLevel): ?string
    {
        if (in_array($this->orgLevel, [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true) || ! $parentLevel) {
            return null;
        }

        return HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? __('Parent');
    }

    public function tableColumnCount(): int
    {
        if ($this->usesDesignationDepartmentListing()) {
            // Designation + Department + Status + Actions (+ Office type for wing-style levels)
            $columns = $this->orgLevel === HrmsOrganogram::LEVEL_HEAD ? 4 : 5;
        } else {
            $columns = 3;

            if (filled($this->parentColumnLabelForLevel(HrmsOrganogram::parentLevelFor($this->orgLevel)))) {
                $columns++;
            }

            if (HrmsOrganogram::usesOfficeScope($this->orgLevel)) {
                $columns++;
            }
        }

        if (! $this->showActionsColumnForList()) {
            $columns--;
        }

        return $columns;
    }

    protected function showActionsColumnForList(): bool
    {
        // Actions always include View for list viewers (edit/delete stay permission-gated in the menu).
        // Sub Office Directors override this to false (read-only list with no View menu).
        return Hrms::can(auth()->user(), 'HRMS_ORG_UNITS', 'read');
    }
}
