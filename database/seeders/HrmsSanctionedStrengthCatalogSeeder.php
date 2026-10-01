<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOffice;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthFootnote;
use App\Models\HrmsSanctionedStrengthOfficeQuota;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Import Master Data snapshot into hrms_sanctioned_strengths*.
 * Inserts only missing cadre / office-quota / footnote rows (by sortOrder / label / body).
 */
class HrmsSanctionedStrengthCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: catalog tables missing — run migrations first.');

            return;
        }

        $imported = $this->importMissingCatalogRows();
        $this->refreshOfficeQuotaPlacements();

        if ($imported > 0) {
            $this->command?->info("HrmsSanctionedStrengthCatalogSeeder: added {$imported} missing cadre row(s).");
        } else {
            $this->command?->info('HrmsSanctionedStrengthCatalogSeeder: catalog rows already present — refreshed office placements.');
        }
    }

    /**
     * Insert snapshot rows that are not already present.
     * Cadre match key: sortOrder (sheet serial).
     */
    private function importMissingCatalogRows(): int
    {
        $path = database_path('seeders/data/navttc_sanctioned_strength_data_check.php');
        if (! is_file($path)) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: snapshot file missing.');

            return 0;
        }

        /** @var array<string, mixed> $snapshot */
        $snapshot = require $path;
        $now = now();
        $imported = 0;

        DB::transaction(function () use ($snapshot, $now, &$imported): void {
            $regularTypeId = HrmsEmployeeType::query()
                ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
                ->value('id');
            $regularTypeId = $regularTypeId ? (int) $regularTypeId : null;

            // Legacy NAVTTC sheet rows belong to the Regular employment type.
            if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                HrmsSanctionedStrength::query()
                    ->whereNull('employeeTypeId')
                    ->update(['employeeTypeId' => $regularTypeId]);
            }

            $existingQuery = HrmsSanctionedStrength::query();
            if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                $existingQuery->where('employeeTypeId', $regularTypeId);
            }
            $existingSortOrders = $existingQuery
                ->pluck('sortOrder')
                ->map(fn ($v): int => (int) $v)
                ->all();
            $existingSortLookup = array_fill_keys($existingSortOrders, true);

            $naibQuery = HrmsSanctionedStrength::query()
                ->whereHas('designation', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['naib qasid']));
            if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                $naibQuery->where('employeeTypeId', $regularTypeId);
            }
            $naibStrengthId = $naibQuery->orderBy('id')->value('id');
            $naibStrengthId = $naibStrengthId ? (int) $naibStrengthId : null;

            foreach ($snapshot['rows'] ?? [] as $row) {
                if (($row['rowType'] ?? '') !== 'data') {
                    continue;
                }

                $sortOrder = (int) ($row['serial'] ?? 0);
                $postName = trim((string) ($row['postName'] ?? ''));
                if ($sortOrder <= 0 || $postName === '') {
                    continue;
                }

                if (isset($existingSortLookup[$sortOrder])) {
                    if ($naibStrengthId === null && mb_strtolower($postName) === 'naib qasid') {
                        $naibStrengthId = (int) HrmsSanctionedStrength::query()
                            ->where('sortOrder', $sortOrder)
                            ->value('id');
                    }

                    continue;
                }

                $designationId = $this->resolveRegularDesignationId($postName);

                $payload = [
                    'designationId' => $designationId,
                    'sanctioned' => max(0, (int) ($row['sanctioned'] ?? 0)),
                    'contingentSlots' => max(0, (int) ($row['contingentDpl'] ?? 0)),
                    'remarks' => $row['remarks'] ?? null,
                    'sortOrder' => $sortOrder,
                    'status' => 'active',
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
                if ($regularTypeId !== null && Schema::hasColumn('hrms_sanctioned_strengths', 'employeeTypeId')) {
                    $payload['employeeTypeId'] = $regularTypeId;
                    $payload['projectId'] = null;
                }

                $strength = HrmsSanctionedStrength::query()->create($payload);

                $existingSortLookup[$sortOrder] = true;
                $imported++;

                if (mb_strtolower($postName) === 'naib qasid') {
                    $naibStrengthId = (int) $strength->getKey();
                }
            }

            if ($naibStrengthId !== null && Schema::hasTable('hrms_sanctioned_strength_office_quotas')) {
                $existingLabels = HrmsSanctionedStrengthOfficeQuota::query()
                    ->where('sanctionedStrengthId', $naibStrengthId)
                    ->pluck('officeLabel')
                    ->map(fn ($v): string => mb_strtolower(trim((string) $v)))
                    ->all();
                $labelLookup = array_fill_keys($existingLabels, true);
                $sort = (int) HrmsSanctionedStrengthOfficeQuota::query()
                    ->where('sanctionedStrengthId', $naibStrengthId)
                    ->max('sortOrder');

                foreach ($snapshot['naibQasidByOffice'] ?? [] as $officeRow) {
                    $office = trim((string) ($officeRow['office'] ?? ''));
                    if ($office === '' || $office === 'Total') {
                        continue;
                    }

                    $labelKey = mb_strtolower($office);
                    if (isset($labelLookup[$labelKey])) {
                        continue;
                    }

                    $placement = $this->resolveOfficePlacement($office);
                    $sort++;

                    HrmsSanctionedStrengthOfficeQuota::query()->create([
                        'sanctionedStrengthId' => $naibStrengthId,
                        'officeLabel' => mb_substr($office, 0, 150),
                        'centreId' => $placement['centreId'],
                        'orgHeadId' => $placement['orgHeadId'],
                        'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'],
                        'orgSubOfficeId' => $placement['orgSubOfficeId'],
                        'sanctioned' => max(0, (int) ($officeRow['sanctioned'] ?? 0)),
                        'sortOrder' => $sort,
                        'createdAt' => $now,
                        'updatedAt' => $now,
                    ]);
                    $labelLookup[$labelKey] = true;
                }
            }

            if (Schema::hasTable('hrms_sanctioned_strength_footnotes')) {
                $existingFootnotes = HrmsSanctionedStrengthFootnote::query()
                    ->pluck('body')
                    ->map(fn ($v): string => mb_strtolower(trim((string) $v)))
                    ->all();
                $footnoteLookup = array_fill_keys($existingFootnotes, true);
                $fnSort = (int) HrmsSanctionedStrengthFootnote::query()->max('sortOrder');

                foreach ($snapshot['footnotes'] ?? [] as $body) {
                    $text = trim((string) $body);
                    if ($text === '') {
                        continue;
                    }

                    $key = mb_strtolower($text);
                    if (isset($footnoteLookup[$key])) {
                        continue;
                    }

                    $fnSort++;
                    HrmsSanctionedStrengthFootnote::query()->create([
                        'body' => $text,
                        'sortOrder' => $fnSort,
                        'status' => 'active',
                        'createdAt' => $now,
                        'updatedAt' => $now,
                    ]);
                    $footnoteLookup[$key] = true;
                }
            }
        });

        return $imported;
    }

    /**
     * Re-resolve organogram FKs on office quotas (and linked SS-NQ posts).
     */
    private function refreshOfficeQuotaPlacements(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strength_office_quotas')) {
            return;
        }

        $quotas = HrmsSanctionedStrengthOfficeQuota::query()->orderBy('id')->get();
        foreach ($quotas as $quota) {
            $label = trim((string) ($quota->officeLabel ?? ''));
            if ($label === '') {
                continue;
            }

            $placement = $this->resolveOfficePlacement($label);
            $quota->fill([
                'centreId' => $placement['centreId'],
                'orgHeadId' => $placement['orgHeadId'],
                'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'],
                'orgSubOfficeId' => $placement['orgSubOfficeId'],
            ])->save();

            if (Schema::hasTable('hrms_posts')) {
                $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $label) ?: 'OFFICE');
                DB::table('hrms_posts')
                    ->where('postCode', 'like', 'SS-NQ-'.$slug.'-%')
                    ->update([
                        'centreId' => $placement['centreId'],
                        'orgHeadId' => $placement['orgHeadId'],
                        'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'],
                        'orgSubOfficeId' => $placement['orgSubOfficeId'],
                        'updatedAt' => now(),
                    ]);
            }
        }
    }

    private function resolveRegularDesignationId(string $postName): int
    {
        $key = mb_strtolower(trim($postName));
        $regularTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

        $query = HrmsDesignation::query()->whereRaw('LOWER(TRIM(name)) = ?', [$key]);
        if ($regularTypeId) {
            $existing = (clone $query)->where('employeeTypeId', (int) $regularTypeId)->orderBy('id')->value('id');
            if ($existing) {
                return (int) $existing;
            }
        }

        $existing = $query->orderBy('id')->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $created = HrmsDesignation::query()->create([
            'name' => mb_substr($postName, 0, 100),
            'status' => 'active',
            'employeeTypeId' => $regularTypeId ? (int) $regularTypeId : null,
        ]);

        return (int) $created->getKey();
    }

    /**
     * @return array{centreId: ?int, orgHeadId: ?int, orgRegionalOfficeId: ?int, orgSubOfficeId: ?int}
     */
    private function resolveOfficePlacement(string $officeLabel): array
    {
        $headId = DB::table('hrms_org_heads')->orderBy('id')->value('id');
        $headId = $headId ? (int) $headId : null;

        $label = mb_strtolower(trim($officeLabel));
        $empty = [
            'centreId' => HrmsOffice::idForType(HrmsOfficeScope::HEAD_OFFICE),
            'orgHeadId' => $headId,
            'orgRegionalOfficeId' => null,
            'orgSubOfficeId' => null,
        ];

        if ($label === '' || str_contains($label, 'hq') || str_contains($label, 'head office')) {
            return $empty;
        }

        $subAliases = [
            'gb' => ['GB', 'GB & AJK', 'AJK'],
            'multan' => ['Multan'],
            'larkana' => ['Larkana'],
            'fata' => ['FATA'],
            'gwadar' => ['Gwadar', 'Gawadar'],
            'gawadar' => ['Gwadar', 'Gawadar'],
        ];

        foreach ($subAliases as $needle => $nameHints) {
            if (! str_contains($label, $needle)) {
                continue;
            }
            $so = $this->findSubOfficeByHints($nameHints);
            if ($so) {
                return [
                    'centreId' => HrmsOffice::idForType(HrmsOfficeScope::SUB_OFFICE),
                    'orgHeadId' => $headId,
                    'orgRegionalOfficeId' => (int) $so->regionalOfficeId,
                    'orgSubOfficeId' => (int) $so->id,
                ];
            }
        }

        $roHints = [
            'islamabad' => ['ICT', 'Islamabad'],
            'ict' => ['ICT', 'Islamabad'],
            'lahore' => ['Lahore'],
            'karachi' => ['Karachi'],
            'peshawar' => ['Peshawar'],
            'quetta' => ['Quetta'],
        ];

        foreach ($roHints as $needle => $nameHints) {
            if (! str_contains($label, $needle)) {
                continue;
            }
            $ro = $this->findRegionalOfficeByHints($nameHints);
            if ($ro) {
                return [
                    'centreId' => HrmsOffice::idForType(HrmsOfficeScope::REGIONAL_OFFICE),
                    'orgHeadId' => $headId,
                    'orgRegionalOfficeId' => (int) $ro->id,
                    'orgSubOfficeId' => null,
                ];
            }
        }

        if (preg_match('/\bro\b/', $label) === 1 || str_starts_with($label, 'ro')) {
            $fallbackRoId = DB::table('hrms_org_regional_offices')->orderBy('id')->value('id');

            return [
                'centreId' => HrmsOffice::idForType(HrmsOfficeScope::REGIONAL_OFFICE),
                'orgHeadId' => $headId,
                'orgRegionalOfficeId' => $fallbackRoId ? (int) $fallbackRoId : null,
                'orgSubOfficeId' => null,
            ];
        }

        return $empty;
    }

    /**
     * @param  list<string>  $hints
     */
    private function findRegionalOfficeByHints(array $hints): ?object
    {
        $query = DB::table('hrms_org_regional_offices');
        $query->where(function ($q) use ($hints): void {
            foreach ($hints as $hint) {
                $q->orWhere('name', 'like', '%'.$hint.'%');
            }
        });

        return $query->orderBy('id')->first();
    }

    /**
     * @param  list<string>  $hints
     */
    private function findSubOfficeByHints(array $hints): ?object
    {
        $query = DB::table('hrms_org_sub_offices');
        $query->where(function ($q) use ($hints): void {
            foreach ($hints as $hint) {
                $q->orWhere('name', 'like', '%'.$hint.'%');
            }
        });

        return $query->orderBy('id')->first();
    }
}
