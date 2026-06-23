<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Support\HrmsOrganogram;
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
        $payScaleIds = $this->ensurePayScales($dataset['rows'] ?? []);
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
            $payScaleId = $bps !== '' ? ($payScaleIds[$bps] ?? null) : null;

            foreach ($this->buildPostRows($serial, $row, $designationId, $payScaleId, $asOf, $now) as $postRow) {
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
    private function buildPostRows(int $serial, array $row, int $designationId, ?int $payScaleId, string $asOf, $now): array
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
                'payScaleId' => $payScaleId,
                'centreId' => null,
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

            $centreId = $this->resolveCentreId($office);
            $sanctioned = max(0, (int) ($row['sanctioned'] ?? 0));
            $filled = max(0, (int) ($row['filled'] ?? 0));
            $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $office) ?? 'OFFICE');

            for ($i = 0; $i < $sanctioned; $i++) {
                $posts[] = [
                    'postCode' => 'SS-NQ-'.$slug.'-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'designationId' => $designationId,
                    'payScaleId' => null,
                    'centreId' => $centreId,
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
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function ensurePayScales(array $rows): array
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            return [];
        }

        $bands = [];
        foreach ($rows as $row) {
            $band = trim((string) ($row['bps'] ?? ''));
            if ($band !== '') {
                $bands[$band] = true;
            }
        }

        $map = [];
        foreach (array_keys($bands) as $band) {
            $band = (string) $band;
            $code = 'BPS-'.str_replace(['/', ' '], '-', strtoupper($band));
            $existingId = DB::table('hrms_pay_scales')->where('code', $code)->value('id');

            if ($existingId) {
                $map[$band] = (int) $existingId;

                continue;
            }

            $map[$band] = (int) DB::table('hrms_pay_scales')->insertGetId([
                'code' => $code,
                'label' => 'BPS '.$band,
                'numericGrade' => null,
                'scaleType' => 'BPS',
                'createdAt' => now(),
                'updatedAt' => now(),
            ]);
        }

        return $map;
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
            'level' => null,
            'status' => 'active',
            'orgHeadId' => HrmsOrganogram::headUnitId(),
        ]);

        return $cache[$key] = (int) $created->getKey();
    }

    private function resolveCentreId(string $officeLabel): int
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9]+/i', '_', $officeLabel) ?? 'OFFICE');
        $existingId = DB::table('hrms_offices')->where('code', $code)->value('id');

        if ($existingId) {
            return (int) $existingId;
        }

        $type = str_contains(strtoupper($officeLabel), 'HQ') ? 'HQ' : 'RO';

        return (int) DB::table('hrms_offices')->insertGetId([
            'code' => $code,
            'name' => $officeLabel,
            'type' => $type,
            'provinceId' => null,
            'isActive' => true,
            'createdAt' => now(),
            'updatedAt' => now(),
        ]);
    }
}
