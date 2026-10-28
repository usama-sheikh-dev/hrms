<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrgSubOfficeResource;
use App\Models\HrmsOrgDirector;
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
        $table = (new HrmsOrgDirector)->getTable();
        $query = HrmsOrgDirector::query()->with(['wing', 'department', 'designation']);
        HrmsOfficeScope::constrainQueryToType($query, HrmsOfficeScope::SUB_OFFICE, $table.'.officeId');

        if ($this->statusFilter === 'active') {
            $query->where($table.'.status', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where($table.'.status', 'inactive');
        }

        if ($this->listSearch !== '') {
            $search = '%'.$this->listSearch.'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('department', fn ($dq) => $dq->where('name', 'LIKE', $search))
                    ->orWhereHas('designation', fn ($dq) => $dq->where('name', 'LIKE', $search));
            });
        }

        $this->applyListSorting($query, $table);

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
        return 3;
    }

    protected function showActionsColumnForList(): bool
    {
        return false;
    }
}
