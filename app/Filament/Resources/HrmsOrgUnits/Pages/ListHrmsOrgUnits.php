<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsOrgUnits\Concerns\ResolvesHrmsOrgUnitLevelResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource;
use App\Filament\Resources\HrmsOrgUnits\HrmsOrgWingResource;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsHeadSeatCapacity;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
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

        if (HrmsOrganogram::isNestedLevel($this->orgLevel)) {
            HrmsOrganogram::assertNestedParentScope($this->orgLevel);
        }

        parent::mount();

        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        $this->activeTab = null;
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

    public function getTitle(): string|Htmlable
    {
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

                if ($this->orgLevel === HrmsOrganogram::LEVEL_HEAD) {
                    $q->orWhereExists(function ($sub) use ($search, $table): void {
                        $sub->selectRaw('1')
                            ->from('hrms_org_unit_tier_map as m')
                            ->join('hrms_org_heads as h', 'h.id', '=', 'm.tierId')
                            ->leftJoin('hrms_designations as d', 'd.id', '=', 'h.designationId')
                            ->leftJoin('hrms_org_departements as dep', 'dep.id', '=', 'h.departmentId')
                            ->whereColumn('m.orgUnitId', $table.'.id')
                            ->where('m.level', HrmsOrganogram::LEVEL_HEAD)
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

        if ($this->orgLevel === HrmsOrganogram::LEVEL_HEAD) {
            $this->hydrateHeadListingRows($paginator);
        }

        return $paginator;
    }

    /**
     * Attach designation / department labels for Head list rows.
     */
    protected function hydrateHeadListingRows(LengthAwarePaginator $paginator): void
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
            ->where('level', HrmsOrganogram::LEVEL_HEAD)
            ->whereIn('orgUnitId', $orgUnitIds)
            ->pluck('tierId', 'orgUnitId');

        $tierIds = $tierByOrgUnit
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $heads = $tierIds === []
            ? collect()
            : HrmsOrgHead::query()
                ->with([
                    'designation:id,name',
                    'department:id,name',
                ])
                ->whereIn('id', $tierIds)
                ->get()
                ->keyBy('id');

        $paginator->setCollection(
            $paginator->getCollection()->map(function (HrmsOrgUnit $unit) use ($tierByOrgUnit, $heads): HrmsOrgUnit {
                $tierId = (int) ($tierByOrgUnit[$unit->id] ?? 0);
                $head = $tierId > 0 ? $heads->get($tierId) : null;

                $unit->setAttribute(
                    'listDesignationName',
                    filled($head?->designation?->name) ? (string) $head->designation->name : null,
                );
                $unit->setAttribute(
                    'listDepartmentName',
                    filled($head?->department?->name)
                        ? (string) $head->department->name
                        : (filled($head?->name) ? (string) $head->name : null),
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

        if ($sortColumn === 'designation' && $this->orgLevel === HrmsOrganogram::LEVEL_HEAD) {
            $query->orderByRaw(
                '(select d.name
                  from hrms_org_unit_tier_map as m
                  inner join hrms_org_heads as h on h.id = m.tierId
                  left join hrms_designations as d on d.id = h.designationId
                  where m.orgUnitId = '.$table.'.id
                    and m.level = ?
                  limit 1) '.$dir,
                [HrmsOrganogram::LEVEL_HEAD]
            )->orderBy($table.'.id', $dir);

            return;
        }

        if ($sortColumn === 'department' && $this->orgLevel === HrmsOrganogram::LEVEL_HEAD) {
            $query->orderByRaw(
                '(select dep.name
                  from hrms_org_unit_tier_map as m
                  inner join hrms_org_heads as h on h.id = m.tierId
                  left join hrms_org_departements as dep on dep.id = h.departmentId
                  where m.orgUnitId = '.$table.'.id
                    and m.level = ?
                  limit 1) '.$dir,
                [HrmsOrganogram::LEVEL_HEAD]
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

        $parentLevel = HrmsOrganogram::parentLevelFor($this->orgLevel);
        $usesOfficeScope = HrmsOrganogram::usesOfficeScope($this->orgLevel);

        return [
            'orgLevel' => $this->orgLevel,
            'breadcrumbLabel' => $levelLabel,
            'boxTitle' => HrmsOrganogram::listBoxTitle($levelLabel),
            'createLabel' => 'Create '.HrmsOrganogram::createButtonLabel($this->orgLevel),
            'createUrl' => $canCreate
                ? HrmsOrganogram::resourceClassForLevel($this->orgLevel)::getUrl(
                    'create',
                    HrmsOrganogram::routeParametersFromRequest()
                )
                : null,
            'parentColumnLabel' => $this->parentColumnLabelForLevel($parentLevel),
            'showOfficeTypeColumn' => $usesOfficeScope,
            'showHeadListingColumns' => $this->orgLevel === HrmsOrganogram::LEVEL_HEAD,
            'officeScopeFilterOptions' => collect(HrmsOfficeScope::organogramDropdownOptions())
                ->prepend(['id' => 'all', 'name' => __('All Office Types')])
                ->all(),
            'tableColspan' => $this->tableColumnCount(),
            'headSeatsAtCapacity' => $this->orgLevel === HrmsOrganogram::LEVEL_HEAD
                && HrmsOrgUnitResource::canCreate()
                && HrmsOrganogram::canCreateAtLevel($this->orgLevel)
                && ! HrmsHeadSeatCapacity::hasAnyCreatableSeat(),
        ];
    }

    private function parentColumnLabelForLevel(?string $parentLevel): ?string
    {
        if ($this->orgLevel === HrmsOrganogram::LEVEL_WING || ! $parentLevel) {
            return null;
        }

        return HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? __('Parent');
    }

    public function tableColumnCount(): int
    {
        if ($this->orgLevel === HrmsOrganogram::LEVEL_HEAD) {
            // Designation + Department + Status + Actions
            return 4;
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
