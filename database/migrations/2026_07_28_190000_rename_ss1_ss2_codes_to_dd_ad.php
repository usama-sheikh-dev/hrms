<?php

declare(strict_types=1);

/**
 * Rename deputy/assistant director codes:
 *   SS1-* → DD-*  (Deputy Director)
 *   SS2-* → AD-*  (Assistant Director)
 */

use App\Support\HrmsOrganogram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameCodes([
            'SS1-' => 'DD-',
            'SS2-' => 'AD-',
        ]);
    }

    public function down(): void
    {
        $this->renameCodes([
            'DD-' => 'SS1-',
            'AD-' => 'SS2-',
        ], reverseSafe: true);
    }

    /**
     * @param  array<string, string>  $map  oldPrefix => newPrefix
     */
    private function renameCodes(array $map, bool $reverseSafe = false): void
    {
        $now = now();

        $tierTables = [
            'hrms_org_section_1' => 'SS1-',
            'hrms_org_section_2' => 'SS2-',
        ];

        // On up: rewrite both tier tables for any SS1-/SS2- codes.
        // On down: only rewrite DD-/AD- hash-style codes.
        if (! $reverseSafe) {
            if (Schema::hasTable('hrms_org_section_1')) {
                $this->rewriteTablePrefix('hrms_org_section_1', 'SS1-', 'DD-', $now);
            }
            if (Schema::hasTable('hrms_org_section_2')) {
                $this->rewriteTablePrefix('hrms_org_section_2', 'SS2-', 'AD-', $now);
            }
        } else {
            if (Schema::hasTable('hrms_org_section_1')) {
                $this->rewriteTablePrefix('hrms_org_section_1', 'DD-', 'SS1-', $now, hashOnly: true);
            }
            if (Schema::hasTable('hrms_org_section_2')) {
                $this->rewriteTablePrefix('hrms_org_section_2', 'AD-', 'SS2-', $now, hashOnly: true);
            }
        }

        if (Schema::hasTable('hrms_org_units')) {
            foreach ([
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => $reverseSafe ? ['DD-', 'SS1-'] : ['SS1-', 'DD-'],
                HrmsOrganogram::LEVEL_SUB_SECTION_2 => $reverseSafe ? ['AD-', 'SS2-'] : ['SS2-', 'AD-'],
            ] as $level => [$from, $to]) {
                $this->rewriteTablePrefix(
                    'hrms_org_units',
                    $from,
                    $to,
                    $now,
                    level: $level,
                    hashOnly: $reverseSafe,
                );
            }
        }

        unset($tierTables, $map);
    }

    private function rewriteTablePrefix(
        string $table,
        string $fromPrefix,
        string $toPrefix,
        $now,
        ?string $level = null,
        bool $hashOnly = false,
    ): void {
        $query = DB::table($table)->where('code', 'like', $fromPrefix.'%');
        if ($level !== null) {
            $query->where('level', $level);
        }

        foreach ($query->orderBy('id')->cursor() as $row) {
            $code = (string) ($row->code ?? '');
            if (! str_starts_with(strtoupper($code), strtoupper($fromPrefix))) {
                continue;
            }

            $suffix = substr($code, strlen($fromPrefix));
            if ($hashOnly && ! preg_match('/^[A-F0-9]{8}$/i', $suffix)) {
                continue;
            }

            DB::table($table)->where('id', $row->id)->update([
                'code' => $toPrefix.$suffix,
                'updatedAt' => $now,
            ]);
        }
    }
};
