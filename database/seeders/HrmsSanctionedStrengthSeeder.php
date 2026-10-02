<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthOfficeQuota;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates hrms_posts SS-* slots from hrms_sanctioned_strengths catalog.
 */
class HrmsSanctionedStrengthSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_posts') || ! Schema::hasTable('hrms_sanctioned_strengths')) {
            $this->command?->warn('HrmsSanctionedStrengthSeeder: required tables missing.');

            return;
        }

        // Ensure catalog exists (adds only missing cadre rows) before creating posts.
        $this->call(HrmsSanctionedStrengthCatalogSeeder::class);

        $catalog = HrmsSanctionedStrength::query()
            ->active()
            ->with(['designation:id,name', 'employeeType:id,code'])
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        if ($catalog->isEmpty()) {
            $this->command?->warn('HrmsSanctionedStrengthSeeder: catalog empty — nothing to seed.');

            return;
        }

        $existingCodes = DB::table('hrms_posts')
            ->where('postCode', 'like', 'SS-%')
            ->pluck('postCode')
            ->mapWithKeys(fn ($code): array => [(string) $code => true])
            ->all();

        $now = now();
        $asOf = HrmsSanctionedStrengthDataCheck::catalogAsOf();
        $batch = [];
        $inserted = 0;
        $skipped = 0;
        $hasSsFk = Schema::hasColumn('hrms_posts', 'sanctionedStrengthId');

        $flush = function () use (&$batch, &$inserted): void {
            if ($batch === []) {
                return;
            }
            DB::table('hrms_posts')->insert($batch);
            $inserted += count($batch);
            $batch = [];
        };

        foreach ($catalog as $row) {
            $payScaleGrade = $this->payScaleGradeForRow($row);

            foreach ($this->buildPostRows($row, $payScaleGrade, $asOf, $now, $hasSsFk) as $postRow) {
                $code = (string) ($postRow['postCode'] ?? '');
                if ($code !== '' && isset($existingCodes[$code])) {
                    $skipped++;

                    continue;
                }

                if ($code !== '') {
                    $existingCodes[$code] = true;
                }
                $batch[] = $postRow;
                if (count($batch) >= 100) {
                    $flush();
                }
            }
        }

        $naib = $catalog->first(
            static fn (HrmsSanctionedStrength $r): bool => mb_strtolower(trim((string) ($r->designation?->name ?? ''))) === 'naib qasid'
        );
        if ($naib) {
            $quotas = HrmsSanctionedStrengthOfficeQuota::query()
                ->where('sanctionedStrengthId', $naib->id)
                ->orderBy('sortOrder')
                ->get();

            foreach ($this->buildNaibQasidOfficeRows($naib, $quotas, $asOf, $now, $hasSsFk) as $postRow) {
                $code = (string) ($postRow['postCode'] ?? '');
                if ($code !== '' && isset($existingCodes[$code])) {
                    $skipped++;

                    continue;
                }

                if ($code !== '') {
                    $existingCodes[$code] = true;
                }
                $batch[] = $postRow;
                if (count($batch) >= 100) {
                    $flush();
                }
            }
        }

        $flush();

        $this->command?->info(sprintf(
            'HrmsSanctionedStrengthSeeder: inserted %d sanctioned post(s), skipped %d existing.',
            $inserted,
            $skipped,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildPostRows(
        HrmsSanctionedStrength $row,
        ?string $payScaleGrade,
        string $asOf,
        $now,
        bool $hasSsFk,
    ): array {
        $sanctioned = max(0, (int) $row->sanctioned);
        $contingent = min($sanctioned, $this->contingentCountFromSnapshot((int) $row->sortOrder));
        $remaining = max(0, $sanctioned - $contingent);

        $quotaSequence = array_merge(
            array_fill(0, $remaining, null),
            array_fill(0, $contingent, 'contingent'),
        );

        $prefix = $this->postCodePrefix($row);
        $posts = [];

        for ($i = 0; $i < $sanctioned; $i++) {
            $post = [
                'postCode' => $prefix.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'designationId' => (int) $row->designationId,
                'payScaleGrade' => $payScaleGrade,
                'centreId' => null,
                'orgHeadId' => null,
                'orgRegionalOfficeId' => null,
                'orgSubOfficeId' => null,
                'sectionId' => null,
                'status' => 'vacant',
                'quotaType' => $quotaSequence[$i] ?? null,
                'sanctionedDate' => $asOf,
                'createdAt' => $now,
                'updatedAt' => $now,
            ];

            if ($hasSsFk) {
                $post['sanctionedStrengthId'] = (int) $row->id;
            }

            $posts[] = $post;
        }

        return $posts;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, HrmsSanctionedStrengthOfficeQuota>  $officeRows
     * @return list<array<string, mixed>>
     */
    private function buildNaibQasidOfficeRows(
        HrmsSanctionedStrength $naib,
        $officeRows,
        string $asOf,
        $now,
        bool $hasSsFk,
    ): array {
        $posts = [];
        $designationId = (int) $naib->designationId;

        foreach ($officeRows as $row) {
            $sanctioned = max(0, (int) $row->sanctioned);
            if ($sanctioned <= 0) {
                continue;
            }

            $office = trim((string) ($row->officeLabel ?? 'OFFICE'));
            $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $office) ?: 'OFFICE');

            for ($i = 0; $i < $sanctioned; $i++) {
                $post = [
                    'postCode' => 'SS-NQ-'.$slug.'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'designationId' => $designationId,
                    'payScaleGrade' => $this->payScaleGradeForRow($naib),
                    'centreId' => $row->centreId,
                    'orgHeadId' => $row->orgHeadId,
                    'orgRegionalOfficeId' => $row->orgRegionalOfficeId,
                    'orgSubOfficeId' => $row->orgSubOfficeId,
                    'sectionId' => null,
                    'status' => 'vacant',
                    'quotaType' => 'regular',
                    'sanctionedDate' => $asOf,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];

                if ($hasSsFk) {
                    $post['sanctionedStrengthId'] = (int) $naib->id;
                }

                $posts[] = $post;
            }
        }

        return $posts;
    }

    private function contingentCountFromSnapshot(int $sortOrder): int
    {
        static $bySortOrder = null;
        if ($bySortOrder === null) {
            $bySortOrder = [];
            $path = database_path('seeders/data/navttc_sanctioned_strength_data_check.php');
            if (is_file($path)) {
                /** @var array<string, mixed> $snapshot */
                $snapshot = require $path;
                foreach ($snapshot['rows'] ?? [] as $snapshotRow) {
                    if (($snapshotRow['rowType'] ?? '') !== 'data') {
                        continue;
                    }
                    $serial = (int) ($snapshotRow['serial'] ?? 0);
                    if ($serial <= 0) {
                        continue;
                    }
                    $bySortOrder[$serial] = max(0, (int) ($snapshotRow['contingentDpl'] ?? 0));
                }
            }
        }

        return $bySortOrder[$sortOrder] ?? 0;
    }

    private function payScaleGradeForRow(HrmsSanctionedStrength $row): ?string
    {
        $designation = DB::table('hrms_designations')
            ->where('id', (int) $row->designationId)
            ->first(['payScaleId']);

        if ($designation === null) {
            return null;
        }

        $payScaleId = (int) ($designation->payScaleId ?? 0);
        if ($payScaleId > 0) {
            $name = DB::table('hrms_pay_scales')->where('id', $payScaleId)->value('name');
            if (filled($name)) {
                return HrmsPayScaleGrades::normalize((string) $name) ?? (string) $name;
            }
        }

        return null;
    }

    private function postCodePrefix(HrmsSanctionedStrength $row): string
    {
        $sort = str_pad((string) max(0, (int) $row->sortOrder), 3, '0', STR_PAD_LEFT);
        $code = (string) ($row->employeeType?->code ?? '');

        if ($code === '' || $code === HrmsEmployeeTypeCatalog::CODE_REGULAR) {
            return 'SS-'.$sort.'-';
        }

        $abbrev = match ($code) {
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => 'DEP',
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => 'STE',
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => 'RP',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT => 'CON',
            default => strtoupper(mb_substr(preg_replace('/[^a-z0-9]+/i', '', $code) ?: 'T', 0, 3)),
        };

        return 'SS-'.$abbrev.'-'.$sort.'-';
    }
}
