<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\User;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeAnalyticsExportStatus;
use App\Support\HrmsEmployeeInactiveReasonOptions;
use App\Support\HrmsEmployeeReportFilterCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;

final class HrmsEmployeeAnalyticsExportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{headers: list<string>, rows: list<list<string>>, count: int}
     */
    public function buildPayload(array $filters, array $selectedColumns, ?int $userId = null): array
    {
        $selected = array_values(array_filter(
            $selectedColumns,
            static fn (mixed $key): bool => is_string($key)
                && collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())
                    ->contains(fn (array $col): bool => $col['key'] === $key),
        ));

        $employees = $this->employeeQuery($filters, $userId)->get();
        $headers = [];
        $rows = [];

        foreach ($employees as $index => $employee) {
            $mapped = HrmsEmployeeReportFilterCatalog::exportRow($employee, $selected, $index + 1);
            if ($index === 0) {
                $headers = array_map([$this, 'utf8'], $mapped['headers']);
            }
            $rows[] = array_map([$this, 'utf8'], $mapped['values']);
        }

        if ($headers === []) {
            $headers = collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())
                ->whereIn('key', $selected)
                ->pluck('label')
                ->map(fn ($label): string => $this->utf8((string) $label))
                ->values()
                ->all();
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'count' => count($rows),
        ];
    }

    /**
     * HTML document for Print (or reuse by PDF path). Prefer this + openFromHtmlJs for print
     * so the browser does not load a one-shot download URL in an iframe (blank preview).
     *
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $selectedColumns
     */
    public function renderHtml(
        array $filters,
        array $selectedColumns,
        ?int $userId = null,
        string $mode = 'print',
        ?string $returnUrl = null,
    ): string {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $payload = $this->buildPayload($filters, $selectedColumns, $userId);

        return $this->utf8(view(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            $this->documentViewData($payload, $mode, $returnUrl),
        )->render());
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $selectedColumns
     */
    public function write(
        string $format,
        string $absolutePath,
        array $filters,
        array $selectedColumns,
        ?int $userId = null,
        ?string $returnUrl = null,
    ): int {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $payload = $this->buildPayload($filters, $selectedColumns, $userId);
        $viewData = $this->documentViewData(
            $payload,
            $format === HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT ? 'print' : 'pdf',
            $format === HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT ? $returnUrl : null,
        );

        if ($format === HrmsEmployeeAnalyticsExportStatus::FORMAT_CSV) {
            $this->writeCsv($absolutePath, $payload['headers'], $payload['rows']);

            return $payload['count'];
        }

        if ($format === HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT) {
            file_put_contents(
                $absolutePath,
                $this->utf8(view(
                    'filament.pages.hrms-reports.partials.employee-analytics-export-document',
                    $viewData,
                )->render()),
            );

            return $payload['count'];
        }

        // Wide column sets clip on fixed A4 landscape — grow page width with column count.
        $paper = $this->pdfPaperSize(count($payload['headers']));

        $pdf = Pdf::loadView(
            'filament.pages.hrms-reports.partials.employee-analytics-export-document',
            $viewData,
        )->setPaper($paper);

        file_put_contents($absolutePath, $pdf->output());

        return $payload['count'];
    }

    /**
     * @param  array{headers: list<string>, rows: list<list<string>>, count: int}  $payload
     * @return array{title: string, generatedAt: string, headers: list<string>, rows: list<list<string>>, mode: string, returnUrl: string, dense: bool, columnCount: int}
     */
    protected function documentViewData(array $payload, string $mode, ?string $returnUrl = null): array
    {
        $columnCount = count($payload['headers']);

        return [
            'title' => __('Employee report'),
            'generatedAt' => now()->format('d-m-Y H:i:s'),
            'headers' => $payload['headers'],
            'rows' => $payload['rows'],
            'mode' => $mode,
            'returnUrl' => (string) ($returnUrl ?? ''),
            'dense' => $columnCount > 12,
            'columnCount' => $columnCount,
        ];
    }

    /**
     * DomPDF page box in points (1/72"). Width grows so many selected columns are not clipped.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    protected function pdfPaperSize(int $columnCount): array
    {
        $columnCount = max(1, $columnCount);
        $a4LandscapeWidth = 842.0;
        $a4LandscapeHeight = 595.0;

        // ~48pt per column; cap so DomPDF stays workable with very large catalogs.
        $width = max($a4LandscapeWidth, min(5600.0, 28.0 + ($columnCount * 48.0)));
        $height = $columnCount > 40
            ? max($a4LandscapeHeight, 842.0)
            : $a4LandscapeHeight;

        return [0.0, 0.0, $width, $height];
    }

    public function filename(string $format): string
    {
        $stamp = now()->format('Y-m-d');

        return match ($format) {
            HrmsEmployeeAnalyticsExportStatus::FORMAT_CSV => 'employee-analytics-'.$stamp.'.csv',
            HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT => 'employee-analytics-'.$stamp.'.html',
            default => 'employee-analytics-'.$stamp.'.pdf',
        };
    }

    public function extension(string $format): string
    {
        return match ($format) {
            HrmsEmployeeAnalyticsExportStatus::FORMAT_CSV => 'csv',
            HrmsEmployeeAnalyticsExportStatus::FORMAT_PRINT => 'html',
            default => 'pdf',
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<HrmsEmployee>
     */
    public function employeeQuery(array $filters, ?int $userId = null): Builder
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
                'extensions',
                'deathCases',
                'disciplinaryActions',
                'deputationOuts',
                'educations.qualification',
                'educations.specializations',
                'educations.technicalQualifications',
                'trainings',
                'documents',
                'houseRequisitions',
                'medicalReimbursements',
                'familyMembers',
                'regularDetail.quota',
                'contractPsdp.project',
                'shortTermDetail.project',
                'domicileProvince',
                'domicileDistrict',
            ]);

        HrmsAdPortalAccess::constrainEmployeesQuery(
            $query,
            $userId ? User::query()->find($userId) : null,
        );

        $officeType = (string) ($filters['appliedOfficeType'] ?? '');
        if ($officeType !== '') {
            HrmsEmployeeReportFilterCatalog::applyOfficeTypeFilter($query, $officeType);
        }

        $this->applyIdListFilter($query, 'orgRegionalOfficeId', $this->stringList($filters['appliedOrgRegionalOfficeFilters'] ?? []));
        $this->applyIdListFilter($query, 'orgSubOfficeId', $this->stringList($filters['appliedOrgSubOfficeFilters'] ?? []));
        $this->applyIdListFilter($query, 'orgWingId', $this->stringList($filters['appliedOrgWingFilters'] ?? []));
        $this->applyIdListFilter(
            $query,
            'directorId',
            array_map('strval', HrmsEmployeeReportFilterCatalog::expandOrgSectionIds(
                $this->stringList($filters['appliedOrgSectionFilters'] ?? [])
            )),
        );
        $this->applyIdListFilter($query, 'deputyDirectorId', $this->stringList($filters['appliedOrgSubSection1Filters'] ?? []));
        $this->applyIdListFilter($query, 'assistantDirectorId', $this->stringList($filters['appliedOrgSubSection2Filters'] ?? []));

        $designationFilters = $this->stringList($filters['appliedDesignationFilters'] ?? []);
        if ($designationFilters !== []) {
            $ids = HrmsEmployeeReportFilterCatalog::designationIdsFromFilter($designationFilters);
            if ($ids === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('designationId', $ids);
            }
        }

        $bpsBands = $this->stringList($filters['appliedBpsBandFilters'] ?? []);
        if ($bpsBands !== []) {
            HrmsEmployeeReportFilterCatalog::applyBpsBandFilters($query, $bpsBands);
        }

        $appointmentModes = $this->stringList($filters['appliedAppointmentModeFilters'] ?? []);
        if ($appointmentModes !== []) {
            $typeCodes = HrmsEmployeeReportFilterCatalog::employeeTypeCodesForFilter($appointmentModes);
            if ($typeCodes === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('employeeType', fn (Builder $q): Builder => $q->whereIn('code', $typeCodes));
            }
        }

        $postNameFilter = trim((string) ($filters['postNameFilter'] ?? ''));
        if ($postNameFilter !== '') {
            $designationIds = HrmsEmployeeReportFilterCatalog::designationIdsMatchingPosts([$postNameFilter]);
            $query->where(function (Builder $q) use ($designationIds): void {
                if ($designationIds !== []) {
                    $q->whereIn('designationId', $designationIds);
                } else {
                    $q->whereRaw('0 = 1');
                }
            });
        }

        $bpsBandFilter = trim((string) ($filters['bpsBandFilter'] ?? ''));
        if ($bpsBandFilter !== '') {
            HrmsEmployeeReportFilterCatalog::applyBpsBandFilters($query, [$bpsBandFilter]);
        }

        $appointmentModeFilter = trim((string) ($filters['appointmentModeFilter'] ?? ''));
        if ($appointmentModeFilter !== '') {
            $typeCodes = HrmsEmployeeReportFilterCatalog::employeeTypeCodesForFilter([$appointmentModeFilter]);
            if ($typeCodes === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('employeeType', fn (Builder $q): Builder => $q->whereIn('code', $typeCodes));
            }
        }

        $genders = $this->stringList($filters['appliedGenderFilters'] ?? []);
        if ($genders !== []) {
            $query->whereIn('gender', array_map(
                static fn (string $g): int => (int) trim($g),
                $genders,
            ));
        }

        $qualifications = $this->stringList($filters['appliedQualificationFilters'] ?? []);
        if ($qualifications !== []) {
            $query->whereIn('qualificationId', array_map('intval', $qualifications));
        }

        $statuses = $this->stringList($filters['appliedStatusFilters'] ?? []);
        if ($statuses !== []) {
            $query->where(function (Builder $outer) use ($statuses): void {
                foreach ($statuses as $status) {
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

        $inactiveReasons = $this->stringList($filters['appliedInactiveReasonFilters'] ?? []);
        if ($inactiveReasons !== []) {
            $knownLabels = HrmsEmployeeInactiveReasonOptions::knownStoredLabels();
            $matchLabels = [];
            $includeOther = false;

            foreach ($inactiveReasons as $reasonId) {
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

        $search = trim((string) ($filters['tableSearch'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('fullName', 'LIKE', $like)
                    ->orWhere('employeeCode', 'LIKE', $like)
                    ->orWhere('email', 'LIKE', $like);
            });
        }

        $sortColumn = $filters['sortColumn'] ?? null;
        $dir = (($filters['sortDirection'] ?? 'asc') === 'desc') ? 'desc' : 'asc';
        $table = (new HrmsEmployee)->getTable();

        if ($sortColumn === 'employee') {
            $query->orderBy($table.'.fullName', $dir);
        } elseif ($sortColumn === 'employeeCode') {
            $query->orderBy($table.'.employeeCode', $dir);
        } elseif ($sortColumn === 'status') {
            $query->orderBy($table.'.status', $dir);
        } elseif ($sortColumn === 'designation') {
            $query->leftJoin('hrms_designations as emp_desig_sort', 'emp_desig_sort.id', '=', $table.'.designationId')
                ->orderBy('emp_desig_sort.name', $dir)
                ->select($table.'.*');
        } elseif ($sortColumn === 'employmentType') {
            $query->leftJoin('hrms_employee_types as emp_type_sort', 'emp_type_sort.id', '=', $table.'.employeeTypeId')
                ->orderBy('emp_type_sort.name', $dir)
                ->select($table.'.*');
        } else {
            $query->orderBy($table.'.fullName');
        }

        return $query;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function writeCsv(string $absolutePath, array $headers, array $rows): void
    {
        $out = fopen($absolutePath, 'w');
        if ($out === false) {
            throw new \RuntimeException('Unable to open export file for writing.');
        }

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     * @param  list<string>  $values
     */
    private function applyIdListFilter(Builder $query, string $column, array $values): void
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
     * @param  mixed  $value
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map('strval', $value));
    }

    private function utf8(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text === '') {
            return '';
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $converted = @mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');

        return is_string($converted) ? $converted : preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? '';
    }
}
