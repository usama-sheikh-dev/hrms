<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthFootnote;
use App\Services\Hrms\HrmsSanctionedStrengthService;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Support\Facades\Schema;

/**
 * Sanctioned strength catalog loader (hrms_sanctioned_strengths*).
 *
 * Runtime never reads the PHP seed snapshot; that file is import-only.
 * donor / cadreGroup are derived from sortOrder; asOf comes from CATALOG_AS_OF.
 * Payload "serial" is the display sheet order (= sortOrder), not a DB column.
 * Payload "postName" comes from designationId → hrms_designations.name.
 */
final class HrmsSanctionedStrengthDataCheck
{
    /**
     * Master Data snapshot date (keep in sync with any import snapshot asOf if reintroduced).
     */
    public const CATALOG_AS_OF = '2026-04-30';

    /**
     * @return array<string, mixed>
     */
    public static function dataset(): array
    {
        return HrmsSanctionedStrengthService::dataset();
    }

    public static function catalogAsOf(): string
    {
        return self::CATALOG_AS_OF;
    }

    /**
     * Catalog from DB in the shape previously provided by the PHP snapshot.
     *
     * @param  int|null  $employeeTypeId  When null and $allTypes is false, defaults to Regular (dashboard).
     * @param  bool  $allTypes  When true, return every employment-type catalog (no type filter).
     * @param  list<int>|null  $employeeTypeIds  Optional multi-type filter (Settings catalog ids; Deputation coerced to Regular).
     * @return array<string, mixed>
     */
    public static function staticDataset(
        ?int $employeeTypeId = null,
        bool $allTypes = false,
        ?array $employeeTypeIds = null,
    ): array {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return self::emptyDataset();
        }

        $resolvedTypeIds = self::normalizeEmployeeTypeIds($employeeTypeIds);
        $resolvedTypeId = $employeeTypeId;
        $hasMultiTypeFilter = $resolvedTypeIds !== [];

        if (! $allTypes && ! $hasMultiTypeFilter && $resolvedTypeId === null
            && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
            $resolvedTypeId = self::regularEmployeeTypeId();
        }

        $query = HrmsSanctionedStrength::query()
            ->active()
            ->with([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'employeeType:id,code,name',
                'project:id,name',
            ])
            ->orderBy('sortOrder')
            ->orderBy('id');

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
            if ($hasMultiTypeFilter) {
                $query->whereIn('employeeTypeId', $resolvedTypeIds);
            } elseif (! $allTypes && $resolvedTypeId !== null) {
                $query->where(
                    'employeeTypeId',
                    HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($resolvedTypeId) ?? $resolvedTypeId,
                );
            } elseif ($allTypes) {
                // Settings shared pool: hide mirrored Deputation twin rows.
                $deputationId = HrmsEmployeeTypeCatalog::deputationTypeId();
                if ($deputationId) {
                    $query->where(function ($q) use ($deputationId): void {
                        $q->whereNull('employeeTypeId')
                            ->orWhere('employeeTypeId', '!=', $deputationId);
                    });
                }
            }
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return self::emptyDataset($allTypes || $hasMultiTypeFilter ? null : $resolvedTypeId);
        }

        $primaryTypeCode = (string) ($rows->first()?->employeeType?->code ?? '');
        $isSingleRegularCadre = ! $allTypes
            && ! $hasMultiTypeFilter
            && ($primaryTypeCode === '' || $primaryTypeCode === HrmsEmployeeTypeCatalog::CODE_REGULAR);

        $asOf = self::catalogAsOf();
        $dataRows = [];
        $management = [];
        $support = [];

        foreach ($rows as $row) {
            $sortOrder = (int) $row->sortOrder;
            $postName = trim((string) ($row->designation?->name ?? ''));
            $payScaleLabel = $row->designation?->payScaleLabel();
            $rowTypeCode = (string) ($row->employeeType?->code ?? '');
            $isRegularRow = $rowTypeCode === '' || $rowTypeCode === HrmsEmployeeTypeCatalog::CODE_REGULAR;
            $payload = [
                'rowType' => 'data',
                // Display / sheet order # (formerly DB serial); kept for UI + donor/cadre helpers.
                'serial' => $sortOrder,
                'postName' => $postName,
                'bps' => filled($payScaleLabel) ? (string) $payScaleLabel : null,
                'sanctioned' => (int) $row->sanctioned,
                'regular' => 0,
                'deputation' => 0,
                'filled' => 0,
                'vacant' => (int) $row->sanctioned,
                'contingentDpl' => null,
                'remarks' => $row->remarks,
                'actualRegularStrength' => null,
                'cadreGroup' => ($isSingleRegularCadre && $isRegularRow)
                    ? self::defaultCadreGroup($sortOrder)
                    : 'support',
                'donor' => ($isSingleRegularCadre && $isRegularRow)
                    ? self::defaultDonor($sortOrder)
                    : 'Unassigned',
                'sanctionedStrengthId' => (int) $row->id,
                'designationId' => (int) $row->designationId,
                'employeeTypeId' => $row->employeeTypeId !== null ? (int) $row->employeeTypeId : null,
                'employeeTypeCode' => $rowTypeCode !== '' ? $rowTypeCode : null,
                'projectId' => $row->projectId !== null ? (int) $row->projectId : null,
                'projectName' => $row->project?->name,
            ];

            $dataRows[] = $payload;
            if ($payload['cadreGroup'] === 'management') {
                $management[] = $payload;
            } else {
                $support[] = $payload;
            }
        }

        $catalogRows = [];
        if ($isSingleRegularCadre) {
            foreach ($dataRows as $payload) {
                if ($payload['cadreGroup'] === 'management') {
                    $catalogRows[] = $payload;
                }
            }
            $catalogRows[] = self::totalShell('Total', $management);
            foreach ($dataRows as $payload) {
                if ($payload['cadreGroup'] !== 'management') {
                    $catalogRows[] = $payload;
                }
            }
            $catalogRows[] = self::totalShell('Total', $support);
            $catalogRows[] = self::totalShell('Grand Total', array_merge($management, $support), 'grand_total');
        } else {
            $catalogRows = $dataRows;
            $catalogRows[] = self::totalShell('Grand Total', $dataRows, 'grand_total');
        }

        return [
            'title' => 'Approved posts & vacancy summary',
            'source' => 'hrms_sanctioned_strengths',
            'asOf' => $asOf,
            'employeeTypeId' => ($allTypes || $hasMultiTypeFilter) ? null : $resolvedTypeId,
            'employeeTypeCode' => ($allTypes || $hasMultiTypeFilter)
                ? null
                : ($primaryTypeCode !== '' ? $primaryTypeCode : null),
            'rows' => $catalogRows,
            'footnotes' => $isSingleRegularCadre ? self::footnotes() : [],
            'naibQasidByOffice' => $isSingleRegularCadre ? self::naibQasidRows() : [],
        ];
    }

    /**
     * @param  list<int|string>|null  $employeeTypeIds
     * @return list<int>
     */
    public static function normalizeEmployeeTypeIds(?array $employeeTypeIds): array
    {
        if ($employeeTypeIds === null || $employeeTypeIds === []) {
            return [];
        }

        $ids = [];
        foreach ($employeeTypeIds as $typeId) {
            $id = filled($typeId) ? (int) $typeId : 0;
            if ($id <= 0) {
                continue;
            }
            $coerced = HrmsEmployeeTypeCatalog::coerceSettingsCatalogTypeId($id) ?? $id;
            if ($coerced > 0) {
                $ids[$coerced] = $coerced;
            }
        }

        return array_values($ids);
    }

    public static function regularEmployeeTypeId(): ?int
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return null;
        }

        $id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function tableRows(): array
    {
        return self::staticDataset()['rows'] ?? [];
    }

    /**
     * Legacy Naib Qasid by-office breakdown removed with office_quotas.
     * Seat distribution now lives in hrms_sanctioned_strength_allocations (form-managed).
     *
     * @return list<array<string, mixed>>
     */
    public static function naibQasidRows(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public static function footnotes(): array
    {
        if (! Schema::hasTable('hrms_sanctioned_strength_footnotes')) {
            return [];
        }

        return HrmsSanctionedStrengthFootnote::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->pluck('body')
            ->map(static fn ($body): string => (string) $body)
            ->values()
            ->all();
    }

    public static function catalogIsReady(): bool
    {
        return Schema::hasTable('hrms_sanctioned_strengths')
            && HrmsSanctionedStrength::query()->active()->exists();
    }

    /**
     * Resolve catalog row id for a sheet sort-order number (legacy SS-NNN postCode fallback).
     */
    public static function strengthIdForSortOrder(int $sortOrder): ?int
    {
        if ($sortOrder <= 0 || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            return null;
        }

        $query = HrmsSanctionedStrength::query()
            ->active()
            ->where('sortOrder', $sortOrder);

        if (Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
            $regularId = self::regularEmployeeTypeId();
            if ($regularId !== null) {
                $query->where('employeeTypeId', $regularId);
            }
        }

        $id = $query->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Cadre group from sheet order (management 1–8, support 9+).
     */
    public static function defaultCadreGroup(int $sortOrder): string
    {
        return $sortOrder >= 1 && $sortOrder <= 8 ? 'management' : 'support';
    }

    /**
     * Donor label from sheet order bands.
     */
    public static function defaultDonor(int $sortOrder): string
    {
        return match (true) {
            $sortOrder >= 1 && $sortOrder <= 5 => 'Government of Pakistan',
            $sortOrder >= 6 && $sortOrder <= 8 => 'Deputation Pool',
            $sortOrder >= 9 && $sortOrder <= 15 => 'PSDP / Development Budget',
            $sortOrder >= 16 && $sortOrder <= 20 => 'Development Partners',
            default => 'Contingent / DPL',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $subset
     * @return array<string, mixed>
     */
    private static function totalShell(string $postName, array $subset, string $rowType = 'total'): array
    {
        $sum = static fn (string $key): int => (int) collect($subset)->sum(fn (array $r): int => (int) ($r[$key] ?? 0));

        return [
            'rowType' => $rowType,
            'serial' => null,
            'postName' => $postName,
            'bps' => null,
            'sanctioned' => $sum('sanctioned'),
            'regular' => 0,
            'deputation' => 0,
            'filled' => 0,
            'vacant' => $sum('sanctioned'),
            'contingentDpl' => $sum('contingentDpl') ?: null,
            'remarks' => null,
            'actualRegularStrength' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyDataset(?int $employeeTypeId = null): array
    {
        return [
            'title' => 'Approved posts & vacancy summary',
            'source' => 'hrms_sanctioned_strengths',
            'asOf' => self::catalogAsOf(),
            'employeeTypeId' => $employeeTypeId,
            'employeeTypeCode' => null,
            'rows' => [],
            'footnotes' => [],
            'naibQasidByOffice' => [],
        ];
    }
}
