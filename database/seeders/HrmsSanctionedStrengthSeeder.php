<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsOffice;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsSanctionedStrengthSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_posts')) {
            $this->command?->warn('HrmsSanctionedStrengthSeeder: hrms_posts table missing.');

            return;
        }

        if (DB::table('hrms_posts')->where('postCode', 'like', 'SS-%')->exists()) {
            $this->command?->info('HrmsSanctionedStrengthSeeder: sanctioned posts already present — skipped.');

            return;
        }

        $dataset = HrmsSanctionedStrengthDataCheck::staticDataset();
        $asOf = $dataset['asOf'] ?? now()->toDateString();
        $now = now();
        $designationCache = [];
        $batch = [];

        foreach ($dataset['rows'] as $row) {
            if (($row['rowType'] ?? '') !== 'data') {
                continue;
            }

            $serial = (int) ($row['serial'] ?? 0);
            if ($serial <= 0) {
                continue;
            }

            $postName = trim((string) ($row['postName'] ?? ''));
            $bps = trim((string) ($row['bps'] ?? ''));
            $designationId = $this->resolveDesignationId($postName, $designationCache);
            $payScaleGrade = $bps !== ''
                ? HrmsPayScaleGrades::normalize('BPS-'.$bps)
                : null;

            if ($payScaleGrade === null && $designationId > 0) {
                $fromDesignation = HrmsDesignation::query()
                    ->whereKey($designationId)
                    ->value('payScaleGrade');
                $payScaleGrade = filled($fromDesignation)
                    ? HrmsPayScaleGrades::normalize((string) $fromDesignation)
                    : null;
            }

            foreach ($this->buildPostRows($serial, $row, $designationId, $payScaleGrade, $asOf, $now) as $postRow) {
                $batch[] = $postRow;

                if (count($batch) >= 100) {
                    DB::table('hrms_posts')->insert($batch);
                    $batch = [];
                }
            }
        }

        $naibDesignationId = $designationCache['naib qasid']
            ?? $this->resolveDesignationId('Naib Qasid', $designationCache);

        foreach ($this->buildNaibQasidOfficeRows($dataset['naibQasidByOffice'] ?? [], $naibDesignationId, $asOf, $now) as $postRow) {
            $batch[] = $postRow;

            if (count($batch) >= 100) {
                DB::table('hrms_posts')->insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            DB::table('hrms_posts')->insert($batch);
        }

        $count = DB::table('hrms_posts')->where('postCode', 'like', 'SS-%')->count();
        $this->command?->info('HrmsSanctionedStrengthSeeder: populated '.$count.' sanctioned posts.');
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<array<string, mixed>>
     */
    private function buildPostRows(int $serial, array $row, int $designationId, ?string $payScaleGrade, string $asOf, $now): array
    {
        $sanctioned = max(0, (int) ($row['sanctioned'] ?? 0));
        $filled = max(0, (int) ($row['filled'] ?? 0));
        $regular = max(0, (int) ($row['regular'] ?? 0));
        $deputation = max(0, (int) ($row['deputation'] ?? 0));
        $contingent = max(0, (int) ($row['contingentDpl'] ?? 0));

        $quotaSequence = array_merge(
            array_fill(0, $regular, 'regular'),
            array_fill(0, $deputation, 'deputation'),
            array_fill(0, $contingent, 'contingent'),
            array_fill(0, max(0, $sanctioned - $regular - $deputation - $contingent), null),
        );

        $prefix = 'SS-'.str_pad((string) $serial, 3, '0', STR_PAD_LEFT).'-';
        $posts = [];

        for ($i = 0; $i < $sanctioned; $i++) {
            $posts[] = [
                'postCode' => $prefix.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'designationId' => $designationId,
                'payScaleGrade' => $payScaleGrade,
                'centreId' => null,
                'orgHeadId' => null,
                'orgRegionalOfficeId' => null,
                'orgSubOfficeId' => null,
                'sectionId' => null,
                'status' => $i < $filled ? 'filled' : 'vacant',
                'quotaType' => $quotaSequence[$i] ?? null,
                'sanctionedDate' => $asOf,
                'createdAt' => $now,
                'updatedAt' => $now,
            ];
        }

        return $posts;
    }

    /**
     * @param  list<array<string, mixed>>  $officeRows
     * @return list<array<string, mixed>>
     */
    private function buildNaibQasidOfficeRows(array $officeRows, int $designationId, string $asOf, $now): array
    {
        if (! Schema::hasTable('hrms_offices')) {
            return [];
        }

        $posts = [];

        foreach ($officeRows as $row) {
            $office = trim((string) ($row['office'] ?? ''));
            if ($office === '' || $office === 'Total') {
                continue;
            }

            $placement = $this->resolveOfficePlacement($office);
            $sanctioned = max(0, (int) ($row['sanctioned'] ?? 0));
            $filled = max(0, (int) ($row['filled'] ?? 0));
            $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $office) ?? 'OFFICE');

            for ($i = 0; $i < $sanctioned; $i++) {
                $posts[] = [
                    'postCode' => 'SS-NQ-'.$slug.'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'designationId' => $designationId,
                    'payScaleGrade' => null,
                    'centreId' => $placement['centreId'],
                    'orgHeadId' => $placement['orgHeadId'],
                    'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'],
                    'orgSubOfficeId' => $placement['orgSubOfficeId'],
                    'sectionId' => null,
                    'status' => $i < $filled ? 'filled' : 'vacant',
                    'quotaType' => 'regular',
                    'sanctionedDate' => $asOf,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
            }
        }

        return $posts;
    }

    /**
     * @param  array<string, int>  $cache
     */
    private function resolveDesignationId(string $postName, array &$cache): int
    {
        $key = mb_strtolower(trim($postName));
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $existing = HrmsDesignation::query()
            ->whereRaw('LOWER(name) = ?', [$key])
            ->orderBy('id')
            ->value('id');

        if ($existing) {
            return $cache[$key] = (int) $existing;
        }

        $created = HrmsDesignation::query()->create([
            'name' => mb_substr($postName, 0, 100),
            'status' => 'active',
            'orgHeadId' => HrmsOrganogram::headUnitId(),
        ]);

        return $cache[$key] = (int) $created->getKey();
    }

    /**
     * Map sanctioned-strength office label → office type id + organogram location FKs.
     *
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

        // Legacy workbook labels: "RO, GB" / "RO, Multan" were Sub Offices.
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
                $roId = (int) $so->regionalOfficeId;
                $roHead = DB::table('hrms_org_regional_offices')->where('id', $roId)->value('headId');

                return [
                    'centreId' => HrmsOffice::idForType(HrmsOfficeScope::SUB_OFFICE),
                    'orgHeadId' => $roHead ? (int) $roHead : $headId,
                    'orgRegionalOfficeId' => $roId,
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
                    'orgHeadId' => $ro->headId ? (int) $ro->headId : $headId,
                    'orgRegionalOfficeId' => (int) $ro->id,
                    'orgSubOfficeId' => null,
                ];
            }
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
                $q->orWhere('name', 'like', '%'.$hint.'%')
                    ->orWhere('code', 'like', '%'.$hint.'%');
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
                $q->orWhere('name', 'like', '%'.$hint.'%')
                    ->orWhere('code', 'like', '%'.$hint.'%');
            }
        });

        return $query->orderBy('id')->first();
    }
}
