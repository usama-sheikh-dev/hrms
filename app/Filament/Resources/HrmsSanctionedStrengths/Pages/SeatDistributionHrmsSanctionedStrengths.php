<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Pages\Concerns\InteractsWithHrmsSanctionedStrengthListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsReportPrintBrowser;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeatDistributionHrmsSanctionedStrengths extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;
    use InteractsWithHrmsSanctionedStrengthListFilters;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.seat-distribution-hrms-sanctioned-strengths';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Seat distribution');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function getPageClasses(): array
    {
        return ['hrms-sanctioned-strength-seat-distribution'];
    }

    public function mount(): void
    {
        if ($this->occupancyFilter === 'partial') {
            $this->occupancyFilter = 'all';
        }

        $requestedType = request()->query('type')
            ?? request()->query('employeeTypeFilter')
            ?? $this->strengthTypeFilter;

        if (filled($requestedType) && (string) $requestedType !== 'all') {
            $typeId = HrmsSanctionedStrengthResource::resolveEmployeeTypeId($requestedType);
            $typeId = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($typeId);

            if (HrmsEmployeeTypeCatalog::isDeputationTypeId($typeId)) {
                $this->redirect(
                    HrmsSanctionedStrengthResource::seatDistributionUrlForEmployeeType(
                        HrmsEmployeeTypeCatalog::regularTypeId()
                    ),
                    navigate: true,
                );

                return;
            }

            $code = $typeId !== null
                ? HrmsSanctionedStrengthResource::resolveEmployeeTypeCode($typeId)
                : null;

            if (filled($code) && HrmsEmployeeType::query()->where('code', $code)->exists()) {
                $this->strengthTypeFilter = (string) $code;
            } else {
                $this->strengthTypeFilter = '';
            }
        } else {
            $this->strengthTypeFilter = '';
        }
    }

    public function resetFilters(): void
    {
        $lockedType = $this->strengthTypeFilter;

        $this->resetSanctionedStrengthListFilters();

        // Employment type is locked from the list URL (filter UI is hidden).
        $this->strengthTypeFilter = $lockedType;
    }

    public function hasActiveListFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || ($this->quotaFilter !== '' && $this->quotaFilter !== 'all')
            || ($this->occupancyFilter !== '' && $this->occupancyFilter !== 'all')
            || trim($this->officeTypeFilter) !== ''
            || trim($this->orgRegionalOfficeFilter) !== ''
            || trim($this->orgSubOfficeFilter) !== '';
    }

    /**
     * @return array{groups: list<array<string, mixed>>, leaves: list<array{key: string, label: string}>, rows: list<array<string, mixed>>, columnTotals: array<string, int>, grandTotal: int}
     */
    public function currentSeatDistributionMatrix(): array
    {
        return HrmsSanctionedStrengthAllocationMatrix::build(
            $this->matrixStrengthRecords()
        );
    }

    public function exportExcel(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $matrix = $this->currentSeatDistributionMatrix();
        $headers = HrmsSanctionedStrengthAllocationMatrix::flatExportHeaders($matrix);
        $rows = HrmsSanctionedStrengthAllocationMatrix::flatExportRows($matrix);

        return $this->downloadCsv(
            'seat-distribution-'.now()->format('Y-m-d_His').'.csv',
            $headers,
            $rows,
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $this->isExporting = true;

        $matrix = $this->currentSeatDistributionMatrix();
        $typeLabel = null;
        $typeId = $this->resolvedEmployeeTypeId();
        if ($typeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
        }

        $title = filled($typeLabel)
            ? __('Seat distribution').' — '.$typeLabel
            : __('Seat distribution');

        $pdf = Pdf::loadView(
            'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
            [
                'title' => $title,
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'matrix' => $matrix,
                'emptyMessage' => __('No seat allocations recorded.'),
            ],
        )->setPaper('a4', 'landscape');

        $filename = 'seat-distribution-'.now()->format('Y-m-d_His').'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
            $this->isExporting = false;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    #[Renderless]
    public function printReport(): void
    {
        $this->authorizeSanctionedStrengthExport();

        try {
            $matrix = $this->currentSeatDistributionMatrix();
            $typeLabel = null;
            $typeId = $this->resolvedEmployeeTypeId();
            if ($typeId !== null) {
                $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
            }

            $title = filled($typeLabel)
                ? __('Seat distribution').' — '.$typeLabel
                : __('Seat distribution');

            $html = view(
                'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
                [
                    'title' => $title,
                    'generatedAt' => now()->format('d-m-Y H:i:s'),
                    'matrix' => $matrix,
                    'emptyMessage' => __('No seat allocations recorded.'),
                ],
            )->render();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        $this->js(HrmsReportPrintBrowser::openFromHtmlJs($html));
    }

    /**
     * Catalog rows for the seat-distribution matrix (respects type / post / BPS / search).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, HrmsSanctionedStrength>
     */
    public function matrixStrengthRecords()
    {
        $query = HrmsSanctionedStrength::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'allocations',
            ]);

        $typeId = $this->resolvedEmployeeTypeId();
        if ($typeId !== null) {
            $query->where('employeeTypeId', $typeId);
        }

        if ($this->postFilter !== '') {
            $postName = $this->postFilter;
            $query->whereHas('designation', function ($q) use ($postName): void {
                $q->where('name', $postName);
            });
        }

        if (trim($this->searchInput) !== '') {
            $search = '%'.trim($this->searchInput).'%';
            $query->where(function ($q) use ($search): void {
                $q->whereHas('designation', function ($dq) use ($search): void {
                    $dq->where('name', 'LIKE', $search)
                        ->orWhereHas('payScale', fn ($pq) => $pq->where('name', 'LIKE', $search));
                });
            });
        }

        $records = $query
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        // Align with report BPS filter (payScaleLabel).
        if ($this->bpsFilter !== '') {
            $bps = $this->bpsFilter;
            $records = $records
                ->filter(static fn (HrmsSanctionedStrength $row): bool => (string) ($row->designation?->payScaleLabel() ?? '') === $bps)
                ->values();
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $typeLabel = null;
        $typeId = $this->resolvedEmployeeTypeId();
        if ($typeId !== null) {
            $typeLabel = HrmsEmployeeTypeCatalog::settingsCatalogLabelForTypeId($typeId);
        }

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? 'Sanctioned Strengths',
            'hubUrl' => $resource::getUrl('index'),
            'listUrl' => HrmsSanctionedStrengthResource::listUrlForEmployeeType(
                filled($this->strengthTypeFilter) ? $this->strengthTypeFilter : null
            ),
            'filteredTypeLabel' => filled($typeLabel) ? (string) $typeLabel : null,
            'boxTitle' => __('Seat distribution'),
            'hasActiveFilters' => $this->hasActiveListFilters(),
            'seatDistributionMatrix' => $this->currentSeatDistributionMatrix(),
            'summary' => $this->detailDataset['summary'] ?? [
                'sanctioned' => 0,
                'filled' => 0,
                'vacant' => 0,
                'fillRate' => 0.0,
            ],
        ];
    }
}
