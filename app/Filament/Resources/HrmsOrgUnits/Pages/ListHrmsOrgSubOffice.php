<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubOfficeResource;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Illuminate\Pagination\LengthAwarePaginator;

class ListHrmsOrgSubOffice extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrgSubOfficeResource::class;

    public string $orgLevel = HrmsOrganogram::LEVEL_SUB_OFFICE;

    public static function getResource(): string
    {
        return HrmsOrgSubOfficeResource::class;
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Sub Office Directors');
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = HrmsOrgUnit::query()
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->where('officeScope', HrmsOfficeScope::SUB_OFFICE)
            ->with(['parent.parent.parent']);

        if ($this->statusFilter === 'active') {
            $query->where('status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'LIKE', $search)
                    ->orWhere('code', 'LIKE', $search);
            });
        }

        $sortable = ['name', 'code', 'status', 'createdAt'];
        if ($this->sortColumn && in_array($this->sortColumn, $sortable, true)) {
            $query->orderBy($this->sortColumn, $this->sortDirection === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('name', 'asc');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return array_merge(parent::getViewData(), [
            'breadcrumbLabel' => __('Sub Office Directors'),
            'boxTitle' => __('Sub Office Directors'),
            'createUrl' => null,
            'readOnlyList' => true,
            'unitViewResourceLevel' => HrmsOrganogram::LEVEL_SECTION,
            'parentColumnLabel' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING],
            'showOfficeTypeColumn' => false,
            'officeScopeFilterOptions' => [],
        ]);
    }

    public function tableColumnCount(): int
    {
        return 4;
    }
}
