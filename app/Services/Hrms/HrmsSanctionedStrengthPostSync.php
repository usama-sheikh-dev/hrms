<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployeeType;
use App\Models\HrmsPost;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPayScaleGrades;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps hrms_posts SS-* slots in sync with a sanctioned-strength catalog row.
 */
final class HrmsSanctionedStrengthPostSync
{
    /**
     * Ensure vacant/occupied post slots match the catalog row's sanctioned count.
     * Never deletes occupied posts; only removes surplus vacant slots.
     */
    public static function sync(HrmsSanctionedStrength $row): void
    {
        if (! Schema::hasTable('hrms_posts')
            || ! Schema::hasColumn('hrms_posts', 'sanctionedStrengthId')
        ) {
            return;
        }

        $row->loadMissing(['designation:id,name', 'employeeType:id,code']);

        $target = max(0, (int) $row->sanctioned);
        $contingent = min($target, max(0, (int) $row->contingentSlots));
        $asOf = HrmsSanctionedStrengthDataCheck::catalogAsOf();
        $payScaleGrade = self::payScaleGradeForRow($row);
        $now = now();

        $existing = HrmsPost::query()
            ->where('sanctionedStrengthId', (int) $row->id)
            ->where('postCode', 'not like', 'SS-NQ-%')
            ->orderBy('id')
            ->get();

        $count = $existing->count();

        if ($count > $target) {
            $surplus = $existing->slice($target);
            foreach ($surplus as $post) {
                if ((string) ($post->status ?? '') === 'vacant') {
                    $post->delete();
                }
            }
            $existing = HrmsPost::query()
                ->where('sanctionedStrengthId', (int) $row->id)
                ->where('postCode', 'not like', 'SS-NQ-%')
                ->orderBy('id')
                ->get();
            $count = $existing->count();
        }

        if ($count < $target) {
            $prefix = self::postCodePrefix($row);
            $existingCodes = DB::table('hrms_posts')
                ->where('postCode', 'like', $prefix.'%')
                ->pluck('postCode')
                ->mapWithKeys(fn ($code): array => [(string) $code => true])
                ->all();

            $nextSeq = 1;
            $batch = [];
            for ($i = $count; $i < $target; $i++) {
                while (isset($existingCodes[$prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT)])) {
                    $nextSeq++;
                }
                $code = $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
                $existingCodes[$code] = true;
                $nextSeq++;

                $batch[] = [
                    'postCode' => $code,
                    'designationId' => (int) $row->designationId,
                    'payScaleGrade' => $payScaleGrade,
                    'centreId' => null,
                    'orgHeadId' => null,
                    'orgRegionalOfficeId' => null,
                    'orgSubOfficeId' => null,
                    'sectionId' => null,
                    'status' => 'vacant',
                    'quotaType' => null,
                    'sanctionedDate' => $asOf,
                    'sanctionedStrengthId' => (int) $row->id,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
            }

            if ($batch !== []) {
                DB::table('hrms_posts')->insert($batch);
            }

            $existing = HrmsPost::query()
                ->where('sanctionedStrengthId', (int) $row->id)
                ->where('postCode', 'not like', 'SS-NQ-%')
                ->orderBy('id')
                ->get();
        }

        // Refresh contingent flags: last N slots are contingent.
        $remaining = max(0, $existing->count() - $contingent);
        foreach ($existing->values() as $index => $post) {
            $desired = $index >= $remaining ? 'contingent' : null;
            if ((string) ($post->quotaType ?? '') !== (string) ($desired ?? '')) {
                $post->quotaType = $desired;
            }
            if ((int) $post->designationId !== (int) $row->designationId) {
                $post->designationId = (int) $row->designationId;
            }
            if ((string) ($post->payScaleGrade ?? '') !== (string) ($payScaleGrade ?? '')) {
                $post->payScaleGrade = $payScaleGrade;
            }
            if ($post->isDirty()) {
                $post->save();
            }
        }
    }

    private static function postCodePrefix(HrmsSanctionedStrength $row): string
    {
        $sort = str_pad((string) max(0, (int) $row->sortOrder), 3, '0', STR_PAD_LEFT);
        $code = (string) ($row->employeeType?->code ?? '');

        // Preserve legacy Regular post namespace (SS-001-…).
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

    private static function payScaleGradeForRow(HrmsSanctionedStrength $row): ?string
    {
        $row->loadMissing(['designation.payScale:id,name']);

        $label = $row->designation?->payScaleLabel();
        if (! filled($label)) {
            return null;
        }

        $bps = trim((string) $label);

        return HrmsPayScaleGrades::normalize($bps) ?? mb_substr($bps, 0, 50);
    }

    public static function nextSortOrderForType(int $employeeTypeId): int
    {
        return (int) (HrmsSanctionedStrength::query()
            ->where('employeeTypeId', $employeeTypeId)
            ->max('sortOrder') ?? 0) + 1;
    }

    public static function regularEmployeeTypeId(): ?int
    {
        $id = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }
}
