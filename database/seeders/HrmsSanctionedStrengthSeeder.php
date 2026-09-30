<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsSanctionedStrength;
use App\Models\HrmsSanctionedStrengthOfficeQuota;
use App\Support\HrmsPayScaleGrades;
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

        // Ensure catalog exists before creating posts.
        $this->call(HrmsSanctionedStrengthCatalogSeeder::class);

        if (DB::table('hrms_posts')->where('postCode', 'like', 'SS-%')->exists()) {
            $this->command?->info('HrmsSanctionedStrengthSeeder: sanctioned posts already present — skipped.');

            return;
        }

        $catalog = HrmsSanctionedStrength::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('serial')
            ->get();

        if ($catalog->isEmpty()) {
            $this->command?->warn('HrmsSanctionedStrengthSeeder: catalog empty — nothing to seed.');

            return;
        }

        $now = now();
        $batch = [];
        $hasSsFk = Schema::hasColumn('hrms_posts', 'sanctionedStrengthId');

        foreach ($catalog as $row) {
            $asOf = optional($row->asOf)->toDateString() ?? now()->toDateString();
            $payScaleGrade = $this->payScaleGradeForRow($row);

            foreach ($this->buildPostRows($row, $payScaleGrade, $asOf, $now, $hasSsFk) as $postRow) {
                $batch[] = $postRow;
                if (count($batch) >= 100) {
                    DB::table('hrms_posts')->insert($batch);
                    $batch = [];
                }
            }
        }

        $naib = $catalog->first(static fn (HrmsSanctionedStrength $r): bool => mb_strtolower((string) $r->postName) === 'naib qasid');
        if ($naib) {
            $asOf = optional($naib->asOf)->toDateString() ?? now()->toDateString();
            $quotas = HrmsSanctionedStrengthOfficeQuota::query()
                ->where('sanctionedStrengthId', $naib->id)
                ->orderBy('sortOrder')
                ->get();

            foreach ($this->buildNaibQasidOfficeRows($naib, $quotas, $asOf, $now, $hasSsFk) as $postRow) {
                $batch[] = $postRow;
                if (count($batch) >= 100) {
                    DB::table('hrms_posts')->insert($batch);
                    $batch = [];
                }
            }
        }

        if ($batch !== []) {
            DB::table('hrms_posts')->insert($batch);
        }

        $count = DB::table('hrms_posts')->where('postCode', 'like', 'SS-%')->count();
        $this->command?->info('HrmsSanctionedStrengthSeeder: populated '.$count.' sanctioned posts.');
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
        $contingent = min($sanctioned, max(0, (int) $row->contingentSlots));
        $remaining = max(0, $sanctioned - $contingent);

        $quotaSequence = array_merge(
            array_fill(0, $remaining, null),
            array_fill(0, $contingent, 'contingent'),
        );

        $prefix = 'SS-'.str_pad((string) $row->serial, 3, '0', STR_PAD_LEFT).'-';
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

    private function payScaleGradeForRow(HrmsSanctionedStrength $row): ?string
    {
        if ($row->payScaleId) {
            $name = DB::table('hrms_pay_scales')->where('id', $row->payScaleId)->value('name');
            if (filled($name)) {
                return HrmsPayScaleGrades::normalize((string) $name) ?? (string) $name;
            }
        }

        $bps = trim((string) ($row->bpsLabel ?? ''));
        if ($bps === '') {
            return null;
        }

        if (preg_match('/(\d+)\s*\/\s*(\d+)/', $bps, $m) === 1) {
            return HrmsPayScaleGrades::normalize('BPS-'.$m[1]);
        }

        if (preg_match('/(\d+)/', $bps, $m) === 1) {
            return HrmsPayScaleGrades::normalize('BPS-'.$m[1]);
        }

        return HrmsPayScaleGrades::normalize($bps);
    }
}
