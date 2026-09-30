<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOffice;
use App\Models\HrmsPayScale;
use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthFootnote;
use App\Models\HrmsSanctionedStrengthOfficeQuota;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time import of the Master Data snapshot into hrms_sanctioned_strengths*.
 * Runtime code reads only from these tables after this seeder runs.
 */
class HrmsSanctionedStrengthCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: catalog tables missing — run migrations first.');

            return;
        }

        if (HrmsSanctionedStrength::query()->exists()) {
            $this->refreshOfficeQuotaPlacements();
            $this->command?->info('HrmsSanctionedStrengthCatalogSeeder: catalog already present — refreshed office placements.');

            return;
        }

        $path = database_path('seeders/data/navttc_sanctioned_strength_data_check.php');
        if (! is_file($path)) {
            $this->command?->warn('HrmsSanctionedStrengthCatalogSeeder: snapshot file missing.');

            return;
        }

        /** @var array<string, mixed> $snapshot */
        $snapshot = require $path;
        $asOf = (string) ($snapshot['asOf'] ?? now()->toDateString());
        $now = now();

        DB::transaction(function () use ($snapshot, $asOf, $now): void {
            $naibStrengthId = null;

            foreach ($snapshot['rows'] ?? [] as $row) {
                if (($row['rowType'] ?? '') !== 'data') {
                    continue;
                }

                $serial = (int) ($row['serial'] ?? 0);
                $postName = trim((string) ($row['postName'] ?? ''));
                if ($serial <= 0 || $postName === '') {
                    continue;
                }

                $bpsLabel = trim((string) ($row['bps'] ?? ''));
                $designationId = $this->resolveRegularDesignationId($postName);
                $payScaleId = $this->resolvePayScaleId($designationId, $bpsLabel);

                $strength = HrmsSanctionedStrength::query()->create([
                    'serial' => $serial,
                    'postName' => mb_substr($postName, 0, 150),
                    'designationId' => $designationId,
                    'payScaleId' => $payScaleId,
                    'bpsLabel' => $bpsLabel !== '' ? mb_substr($bpsLabel, 0, 20) : null,
                    'sanctioned' => max(0, (int) ($row['sanctioned'] ?? 0)),
                    'contingentSlots' => max(0, (int) ($row['contingentDpl'] ?? 0)),
                    'remarks' => $row['remarks'] ?? null,
                    'cadreGroup' => HrmsSanctionedStrengthDataCheck::defaultCadreGroup($serial),
                    'donor' => HrmsSanctionedStrengthDataCheck::defaultDonor($serial),
                    'sortOrder' => $serial,
                    'status' => 'active',
                    'asOf' => $asOf,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);

                if (mb_strtolower($postName) === 'naib qasid') {
                    $naibStrengthId = (int) $strength->getKey();
                }
            }

            if ($naibStrengthId !== null) {
                $sort = 0;
                foreach ($snapshot['naibQasidByOffice'] ?? [] as $officeRow) {
                    $office = trim((string) ($officeRow['office'] ?? ''));
                    if ($office === '' || $office === 'Total') {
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
                }
            }

            if (Schema::hasTable('hrms_sanctioned_strength_footnotes')
                && ! HrmsSanctionedStrengthFootnote::query()->exists()
            ) {
                $fnSort = 0;
                foreach ($snapshot['footnotes'] ?? [] as $body) {
                    $text = trim((string) $body);
                    if ($text === '') {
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
                }
            }
        });

        $count = HrmsSanctionedStrength::query()->count();
        $this->command?->info("HrmsSanctionedStrengthCatalogSeeder: imported {$count} cadre rows.");
    }

    /**
     * Re-resolve organogram FKs on office quotas (and linked SS-NQ posts) when catalog already exists.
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
            'orgHeadId' => HrmsOrganogram::headUnitId(),
        ]);

        return (int) $created->getKey();
    }

    private function resolvePayScaleId(int $designationId, string $bpsLabel): ?int
    {
        $fromDesignation = HrmsDesignation::query()->whereKey($designationId)->first(['payScaleId', 'employeeTypeId', 'payScaleGrade']);
        if ($fromDesignation?->payScaleId) {
            return (int) $fromDesignation->payScaleId;
        }

        $typeId = (int) ($fromDesignation?->employeeTypeId ?? 0);
        if ($typeId <= 0) {
            $typeId = (int) (HrmsEmployeeType::query()
                ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
                ->value('id') ?? 0);
        }

        if ($typeId <= 0) {
            return null;
        }

        $candidates = [];
        if (preg_match('/(\d+)\s*\/\s*(\d+)/', $bpsLabel, $m) === 1) {
            $candidates[] = 'BPS-'.(int) $m[2];
            $candidates[] = 'BPS-'.(int) $m[1];
        } elseif (preg_match('/(\d+)/', $bpsLabel, $m) === 1) {
            $candidates[] = 'BPS-'.(int) $m[1];
        }

        $grade = trim((string) ($fromDesignation?->payScaleGrade ?? ''));
        if ($grade !== '') {
            array_unshift($candidates, $grade);
        }

        foreach ($candidates as $name) {
            $normalized = HrmsPayScaleGrades::normalize($name) ?? $name;
            $id = HrmsPayScale::idForEmployeeTypeAndName($typeId, $normalized);
            if ($id) {
                return $id;
            }
        }

        return null;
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

        // Workbook labels like "RO, Lahore" when named ROs are not seeded yet:
        // still attach Regional Office type (and first RO row if any) instead of HQ.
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
