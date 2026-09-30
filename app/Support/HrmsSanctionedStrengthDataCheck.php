<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthFootnote;
use App\Models\HrmsSanctionedStrengthOfficeQuota;
use App\Services\Hrms\HrmsSanctionedStrengthService;
use Illuminate\Support\Facades\Schema;

/**
 * Sanctioned strength catalog loader (hrms_sanctioned_strengths*).
 *
 * Runtime never reads the PHP seed snapshot; that file is import-only.
 */
final class HrmsSanctionedStrengthDataCheck
{
    /**
     * @return array<string, mixed>
     */
    public static function dataset(): array
    {
        return HrmsSanctionedStrengthService::dataset();
    }

    /**
     * Catalog from DB in the shape previously provided by the PHP snapshot.
     *
     * @return array<string, mixed>
     */
    public static function staticDataset(): array
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            return self::emptyDataset();
        }

        $rows = HrmsSanctionedStrength::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('serial')
            ->get();

        if ($rows->isEmpty()) {
            return self::emptyDataset();
        }

        $asOf = null;
        foreach ($rows as $row) {
            if ($row->asOf !== null) {
                $asOf = optional($row->asOf)->toDateString();
                break;
            }
        }
        $asOf = $asOf ?? now()->toDateString();

        $dataRows = [];
        $management = [];
        $support = [];

        foreach ($rows as $row) {
            $payload = [
                'rowType' => 'data',
                'serial' => (int) $row->serial,
                'postName' => (string) $row->postName,
                'bps' => $row->bpsLabel !== null && $row->bpsLabel !== '' ? (string) $row->bpsLabel : null,
                'sanctioned' => (int) $row->sanctioned,
                'regular' => 0,
                'deputation' => 0,
                'filled' => 0,
                'vacant' => (int) $row->sanctioned,
                'contingentDpl' => (int) $row->contingentSlots > 0 ? (int) $row->contingentSlots : null,
                'remarks' => $row->remarks,
                'actualRegularStrength' => null,
                'cadreGroup' => (string) ($row->cadreGroup ?: self::defaultCadreGroup((int) $row->serial)),
                'donor' => $row->donor !== null && $row->donor !== ''
                    ? (string) $row->donor
                    : self::defaultDonor((int) $row->serial),
                'sanctionedStrengthId' => (int) $row->id,
                'designationId' => (int) $row->designationId,
                'payScaleId' => $row->payScaleId !== null ? (int) $row->payScaleId : null,
            ];

            $dataRows[] = $payload;
            if ($payload['cadreGroup'] === 'management') {
                $management[] = $payload;
            } else {
                $support[] = $payload;
            }
        }

        $catalogRows = [];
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

        return [
            'title' => 'Approved posts & vacancy summary',
            'source' => 'hrms_sanctioned_strengths',
            'asOf' => $asOf,
            'rows' => $catalogRows,
            'footnotes' => self::footnotes(),
            'naibQasidByOffice' => self::naibQasidRows(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function tableRows(): array
    {
        return self::staticDataset()['rows'] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function naibQasidRows(): array
    {
        if (! Schema::hasTable('hrms_sanctioned_strength_office_quotas')) {
            return [];
        }

        $quotas = HrmsSanctionedStrengthOfficeQuota::query()
            ->with(['orgHead:id,name', 'orgRegionalOffice:id,name', 'orgSubOffice:id,name'])
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        if ($quotas->isEmpty()) {
            return [];
        }

        $rows = [];
        $totalSan = 0;

        foreach ($quotas as $quota) {
            $sanctioned = (int) $quota->sanctioned;
            $totalSan += $sanctioned;
            $office = trim((string) ($quota->officeLabel ?? ''));
            if ($office === '') {
                $office = match (true) {
                    $quota->orgSubOfficeId !== null => (string) ($quota->orgSubOffice?->name ?? 'Sub Office'),
                    $quota->orgRegionalOfficeId !== null => (string) ($quota->orgRegionalOffice?->name ?? 'Regional Office'),
                    $quota->orgHeadId !== null => (string) ($quota->orgHead?->name ?? 'Head Office'),
                    default => 'Unknown',
                };
            }

            $rows[] = [
                'office' => $office,
                'sanctioned' => $sanctioned,
                'filled' => 0,
                'vacant' => $sanctioned,
                'sanctionedStrengthId' => (int) $quota->sanctionedStrengthId,
                'centreId' => $quota->centreId !== null ? (int) $quota->centreId : null,
                'orgHeadId' => $quota->orgHeadId !== null ? (int) $quota->orgHeadId : null,
                'orgRegionalOfficeId' => $quota->orgRegionalOfficeId !== null ? (int) $quota->orgRegionalOfficeId : null,
                'orgSubOfficeId' => $quota->orgSubOfficeId !== null ? (int) $quota->orgSubOfficeId : null,
            ];
        }

        $rows[] = [
            'office' => 'Total',
            'sanctioned' => $totalSan,
            'filled' => 0,
            'vacant' => $totalSan,
            'rowType' => 'total',
        ];

        return $rows;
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

    public static function defaultCadreGroup(int $serial): string
    {
        return $serial >= 1 && $serial <= 8 ? 'management' : 'support';
    }

    public static function defaultDonor(int $serial): string
    {
        return match (true) {
            $serial >= 1 && $serial <= 5 => 'Government of Pakistan',
            $serial >= 6 && $serial <= 8 => 'Deputation Pool',
            $serial >= 9 && $serial <= 15 => 'PSDP / Development Budget',
            $serial >= 16 && $serial <= 20 => 'Development Partners',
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
    private static function emptyDataset(): array
    {
        return [
            'title' => 'Approved posts & vacancy summary',
            'source' => 'hrms_sanctioned_strengths',
            'asOf' => now()->toDateString(),
            'rows' => [],
            'footnotes' => [],
            'naibQasidByOffice' => [],
        ];
    }
}
