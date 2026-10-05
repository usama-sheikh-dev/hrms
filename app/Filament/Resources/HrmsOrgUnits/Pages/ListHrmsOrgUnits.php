<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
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
use Illuminate\Support\Facades\DB;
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
        $table = (new HrmsOrgUnit)->getTable();
        $query = HrmsOrgUnit::query()
            ->where($table.'.level', $this->orgLevel)
            ->with('parent');

        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING) {
            HrmsOrganogram::applyDirectorGeneralWingScope($query);
        }

        if ($this->statusFilter === 'active') {
            $query->where($table.'.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where($table.'.status', 'inactive');
        }

        if (HrmsOrganogram::usesOfficeScope($this->orgLevel)
            && $this->officeScopeFilter !== 'all'
            && in_array($this->officeScopeFilter, HrmsOfficeScope::values(), true)) {
            HrmsOfficeScope::constrainQueryToType($query, $this->officeScopeFilter, $table.'.officeId');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search, $table): void {
                $q->where($table.'.name', 'LIKE', $search);

                if ($this->usesDesignationDepartmentListing()) {
                    $tierTable = $this->designationListingTierTable();
                    $q->orWhereExists(function ($sub) use ($search, $table, $tierTable): void {
                        $sub->selectRaw('1')
                            ->from('hrms_org_unit_tier_map as m')
                            ->join($tierTable.' as t', 't.id', '=', 'm.tierId')
                            ->leftJoin('hrms_designations as d', 'd.id', '=', 't.designationId')
                            ->leftJoin('hrms_org_departements as dep', 'dep.id', '=', 't.departmentId')
                            ->whereColumn('m.orgUnitId', $table.'.id')
                            ->where('m.level', $this->orgLevel)
                            ->where(function ($names) use ($search): void {
                                $names->where('d.name', 'LIKE', $search)
                                    ->orWhere('dep.name', 'LIKE', $search);
                            });
                    });
                }
            });
        }

        $this->applyListSorting($query, $table);

        $paginator = $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );

        if ($this->usesDesignationDepartmentListing()) {
            $this->hydrateDesignationDepartmentListingRows($paginator);
        }

        return $paginator;
    }

    /**
     * Attach designation / department labels for Head / Wing / Director list rows.
     */
    protected function hydrateDesignationDepartmentListingRows(LengthAwarePaginator $paginator): void
    {
        $orgUnitIds = $paginator->getCollection()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($orgUnitIds === []) {
            return;
        }

        $tierByOrgUnit = DB::table('hrms_org_unit_tier_map')
            ->where('level', $this->orgLevel)
            ->whereIn('orgUnitId', $orgUnitIds)
            ->pluck('tierId', 'orgUnitId');

        $tierIds = $tierByOrgUnit
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $tierQuery = match ($this->orgLevel) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query(),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query(),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgDirector::query(),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgDeputyDirector::query(),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgAssistantDirector::query(),
            default => null,
        };

        $tiers = ($tierIds === [] || $tierQuery === null)
            ? collect()
            : $tierQuery
                ->with([
                    'designation:id,name',
                    'department:id,name',
                ])
                ->whereIn('id', $tierIds)
                ->get()
                ->keyBy('id');

        $paginator->setCollection(
            $paginator->getCollection()->map(function (HrmsOrgUnit $unit) use ($tierByOrgUnit, $tiers): HrmsOrgUnit {
                $tierId = (int) ($tierByOrgUnit[$unit->id] ?? 0);
                $tier = $tierId > 0 ? $tiers->get($tierId) : null;

                $unit->setAttribute(
                    'listDesignationName',
                    filled($tier?->designation?->name) ? (string) $tier->designation->name : null,
                );
                $unit->setAttribute(
                    'listDepartmentName',
                    filled($tier?->department?->name)
                        ? (string) $tier->department->name
                        : (filled($tier?->name) ? (string) $tier->name : null),
                );

                return $unit;
            })
        );
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsOrgUnit>  $query
     */
    protected function applyListSorting($query, string $table): void
    {
        $dir = $this->sortDirection === 'desc' ? 'desc' : 'asc';
        $sortColumn = $this->sortColumn;

        if ($sortColumn === 'parentName') {
            $query->orderByRaw(
                '(select p.name from '.$table.' as p where p.id = '.$table.'.parentId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'officeType') {
            $query->orderByRaw(
                '(select o.sortOrder from hrms_offices as o where o.id = '.$table.'.officeId) '.$dir
            )->orderByRaw(
                '(select o.name from hrms_offices as o where o.id = '.$table.'.officeId) '.$dir
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'designation' && $this->usesDesignationDepartmentListing()) {
            $tierTable = $this->designationListingTierTable();
            $query->orderByRaw(
                '(select d.name
                  from hrms_org_unit_tier_map as m
                  inner join '.$tierTable.' as t on t.id = m.tierId
                  left join hrms_designations as d on d.id = t.designationId
                  where m.orgUnitId = '.$table.'.id
                    and m.level = ?
                  limit 1) '.$dir,
                [$this->orgLevel]
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'department' && $this->usesDesignationDepartmentListing()) {
            $tierTable = $this->designationListingTierTable();
            $query->orderByRaw(
                '(select dep.name
                  from hrms_org_unit_tier_map as m
                  inner join '.$tierTable.' as t on t.id = m.tierId
                  left join hrms_org_departements as dep on dep.id = t.departmentId
                  where m.orgUnitId = '.$table.'.id
                    and m.level = ?
                  limit 1) '.$dir,
                [$this->orgLevel]
            )->orderBy($table.'.id', $dir);

            return;
        }

        $sortable = ['id', 'name', 'status', 'createdAt'];
        \App\Support\HrmsCodedListSorting::apply(
            $query,
            $sortColumn,
            $dir,
            $sortable,
            [],
            $table,
        );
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
        $unit = HrmsOrgUnit::query()->find($orgUnitId);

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
        $unit = HrmsOrgUnit::query()->with('parent')->find($orgUnitId);

        if (! $unit) {
            $this->alertType = 'error';
            $this->alertMessage = 'Organogram unit not found.';

            return;
        }

        if (! HrmsOrgUnitResource::canEnable($unit)) {
            $this->alertType = 'error';
            if ($unit->status !== 'inactive') {
                $this->alertMessage = 'This unit is already active.';
            } elseif ($unit->parent && $unit->parent->status !== 'active') {
                $parentLabel = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->parent->level] ?? 'parent';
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
                HrmsOrganogram::LEVEL_HEAD => 'ri-user-star-line',
                HrmsOrganogram::LEVEL_WING => 'ri-building-4-line',
                HrmsOrganogram::LEVEL_SECTION => 'ri-user-settings-line',
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'ri-user-shared-2-line',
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

    private function designationListingTierTable(): string
    {
        return match ($this->orgLevel) {
            HrmsOrganogram::LEVEL_HEAD => 'hrms_org_heads',
            HrmsOrganogram::LEVEL_WING => 'hrms_org_wings',
            HrmsOrganogram::LEVEL_SECTION => 'hrms_org_directors',
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'hrms_org_deputy_directors',
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'hrms_org_assistant_directors',
            default => 'hrms_org_heads',
        };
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
            return $this->orgLevel === HrmsOrganogram::LEVEL_HEAD ? 4 : 5;
        }

        $columns = 3;

        if (filled($this->parentColumnLabelForLevel(HrmsOrganogram::parentLevelFor($this->orgLevel)))) {
            $columns++;
        }

        if (HrmsOrganogram::usesOfficeScope($this->orgLevel)) {
            $columns++;
        }

        return $columns;
    }
}
