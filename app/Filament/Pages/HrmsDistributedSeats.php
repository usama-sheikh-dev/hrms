<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\InteractsWithHrmsSanctionedStrengthListFilters;
use App\Filament\Pages\Reports\Concerns\InteractsWithHrmsReportPage;
use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsReportPrintBrowser;
use App\Support\HrmsRouting;
use App\Support\HrmsSanctionedStrengthAllocationMatrix;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmsDistributedSeats extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;
    use InteractsWithHrmsReportPage;
    use InteractsWithHrmsSanctionedStrengthListFilters;

    protected static ?string $title = 'Distributed Seats';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_DISTRIBUTED_SEATS;

    protected static ?string $slug = HrmsRouting::PAGE_DISTRIBUTED_SEATS;

    protected string $view = 'filament.pages.distributed-seats';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_DISTRIBUTED_SEATS;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::mayLoginToPanel($user)
            || Hrms::can($user, 'HRMS_REPORTS', 'read');
    }

    public function mount(): void
    {
        // Occupancy belongs on Sanctioned Strength, not this allocation report.
        $this->occupancyFilter = 'all';

        if ($this->strengthTypeFilter !== '' && $this->strengthTypeFilter !== 'all') {
            $exists = HrmsEmployeeType::query()
                ->where('code', $this->strengthTypeFilter)
                ->exists();
            if (! $exists) {
                $this->strengthTypeFilter = '';
            }
        } else {
            $this->strengthTypeFilter = '';
        }

        if ($this->strengthTypeFilter !== '' && $this->strengthTypeFilters === []) {
            $this->strengthTypeFilters = [$this->strengthTypeFilter];
        }
    }

    public function hasActiveListFilters(): bool
    {
        return trim($this->searchInput) !== ''
            || $this->postFilters !== []
            || $this->bpsFilters !== []
            || trim($this->postFilter) !== ''
            || trim($this->bpsFilter) !== ''
            || $this->strengthTypeFilters !== []
            || $this->strengthTypeFilter !== ''
            || trim($this->officeTypeFilter) !== ''
            || trim($this->orgRegionalOfficeFilter) !== ''
            || trim($this->orgSubOfficeFilter) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $matrix = $this->currentSeatDistributionMatrix();

        return [
            'breadcrumbLabel' => __('Distributed Seats'),
            'boxTitle' => __('Distributed Seats'),
            'dashboardUrl' => Dashboard::getUrl(),
            'hasActiveFilters' => $this->hasActiveListFilters(),
            'seatDistributionMatrix' => $matrix,
            'summary' => $this->matrixAwareSummary($matrix),
        ];
    }

    /**
     * Prefer allocation-matrix totals when office filters narrow the view
     * (detailDataset occupancy can be 0 when no posts exist at that office yet).
     *
     * @param  array{grandTotal?: int}  $matrix
     * @return array{sanctioned: int, filled: int, vacant: int, fillRate: float}
     */
    protected function matrixAwareSummary(array $matrix): array
    {
        $detail = $this->detailDataset['summary'] ?? [
            'sanctioned' => 0,
            'filled' => 0,
            'vacant' => 0,
            'fillRate' => 0.0,
        ];

        $officeFilters = HrmsSanctionedStrengthAllocationMatrix::normalizeOfficeFilters(
            $this->matrixOfficeFilters()
        );
        if (! HrmsSanctionedStrengthAllocationMatrix::officeFiltersActive($officeFilters)) {
            return [
                'sanctioned' => (int) ($detail['sanctioned'] ?? 0),
                'filled' => (int) ($detail['filled'] ?? 0),
                'vacant' => (int) ($detail['vacant'] ?? 0),
                'fillRate' => (float) ($detail['fillRate'] ?? 0.0),
            ];
        }

        $sanctioned = (int) ($matrix['grandTotal'] ?? 0);
        $filled = (int) ($detail['filled'] ?? 0);
        if ($filled > $sanctioned) {
            $filled = $sanctioned;
        }
        $vacant = max(0, $sanctioned - $filled);

        return [
            'sanctioned' => $sanctioned,
            'filled' => $filled,
            'vacant' => $vacant,
            'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
        ];
    }

    public function resetFilters(): void
    {
        $this->resetSanctionedStrengthListFilters();
    }

    /**
     * @return array{groups: list<array<string, mixed>>, leaves: list<array{key: string, label: string}>, rows: list<array<string, mixed>>, columnTotals: array<string, int>, grandTotal: int}
     */
    public function currentSeatDistributionMatrix(): array
    {
        return HrmsSanctionedStrengthAllocationMatrix::build(
            $this->matrixStrengthRecords(),
            $this->matrixOfficeFilters(),
        );
    }

    /**
     * @return array{officeType: string|null, orgRegionalOfficeId: string|null, orgSubOfficeId: string|null}
     */
    protected function matrixOfficeFilters(): array
    {
        return [
            'officeType' => $this->officeTypeFilter !== '' ? $this->officeTypeFilter : null,
            'orgRegionalOfficeId' => $this->orgRegionalOfficeFilter !== '' ? $this->orgRegionalOfficeFilter : null,
            'orgSubOfficeId' => $this->orgSubOfficeFilter !== '' ? $this->orgSubOfficeFilter : null,
        ];
    }

    public function exportExcel(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $matrix = $this->currentSeatDistributionMatrix();
        $headers = HrmsSanctionedStrengthAllocationMatrix::flatExportHeaders($matrix);
        $rows = HrmsSanctionedStrengthAllocationMatrix::flatExportRows($matrix);

        return $this->downloadCsv(
            'distributed-seats-'.now()->format('Y-m-d_His').'.csv',
            $headers,
            $rows,
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $this->authorizeSanctionedStrengthExport();

        $this->isExporting = true;

        $matrix = $this->currentSeatDistributionMatrix();

        $pdf = Pdf::loadView(
            'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
            [
                'title' => __('Distributed Seats'),
                'generatedAt' => now()->format('d-m-Y H:i:s'),
                'matrix' => $matrix,
                'emptyMessage' => __('No seat allocations recorded.'),
            ],
        )->setPaper('a4', 'landscape');

        $filename = 'distributed-seats-'.now()->format('Y-m-d_His').'.pdf';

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

            $html = view(
                'filament.resources.hrms.sanctioned-strengths.partials.seat-distribution-export-document',
                [
                    'title' => __('Distributed Seats'),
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
     * @return \Illuminate\Database\Eloquent\Collection<int, HrmsSanctionedStrength>
     */
    public function matrixStrengthRecords()
    {
        $this->syncLegacyStrengthTypeFilterIntoMulti();

        $query = HrmsSanctionedStrength::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'allocations',
            ]);

        $typeIds = $this->resolvedEmployeeTypeIds();
        if (count($typeIds) === 1) {
            $query->where('employeeTypeId', $typeIds[0]);
        } elseif ($typeIds !== []) {
            $query->whereIn('employeeTypeId', $typeIds);
        } else {
            $deputationId = HrmsEmployeeTypeCatalog::deputationTypeId();
            if ($deputationId) {
                $query->where(function ($q) use ($deputationId): void {
                    $q->whereNull('employeeTypeId')
                        ->orWhere('employeeTypeId', '!=', $deputationId);
                });
            }
        }

        $postNames = $this->postFilters;
        if ($postNames === [] && $this->postFilter !== '') {
            $postNames = [$this->postFilter];
        }
        if ($postNames !== []) {
            $query->whereHas('designation', function ($q) use ($postNames): void {
                $q->whereIn('name', $postNames);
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

        $bpsList = $this->bpsFilters;
        if ($bpsList === [] && $this->bpsFilter !== '') {
            $bpsList = [$this->bpsFilter];
        }
        if ($bpsList !== []) {
            $records = $records
                ->filter(static fn (HrmsSanctionedStrength $row): bool => in_array(
                    (string) ($row->designation?->payScaleLabel() ?? ''),
                    $bpsList,
                    true,
                ))
                ->values();
        }

        return $records;
    }
}
