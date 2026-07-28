<?php

declare(strict_types=1);

/**
 * Rename section codes from SEC-* / *-SEC to RO-* / *-RO
 * (section code prefix aligned to RO per product request).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameSectionCodes();
    }

    public function down(): void
    {
        $now = now();

        foreach (['hrms_org_sections' => null, 'hrms_org_units' => 'section'] as $table => $level) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table);
            if ($level !== null) {
                $query->where('level', $level);
            }

            foreach ($query->orderBy('id')->cursor() as $row) {
                $code = (string) ($row->code ?? '');
                $new = null;
                if (preg_match('/^RO-[A-F0-9]{8}$/i', $code)) {
                    $new = 'SEC-'.substr($code, 3);
                } elseif (str_ends_with(strtoupper($code), '-RO') && str_contains(strtoupper($code), '-DG-')) {
                    $new = substr($code, 0, -3).'-SEC';
                }
                if ($new === null) {
                    continue;
                }
                DB::table($table)->where('id', $row->id)->update([
                    'code' => $new,
                    'updatedAt' => $now,
                ]);
            }
        }
    }

    private function renameSectionCodes(): void
    {
        $now = now();

        if (Schema::hasTable('hrms_org_sections')) {
            foreach (DB::table('hrms_org_sections')->orderBy('id')->cursor() as $row) {
                $code = (string) ($row->code ?? '');
                $new = $this->toRoCode($code);
                if ($new === null || $new === $code) {
                    continue;
                }
                DB::table('hrms_org_sections')->where('id', $row->id)->update([
                    'code' => $new,
                    'updatedAt' => $now,
                ]);
            }
        }

        if (Schema::hasTable('hrms_org_units')) {
            foreach (DB::table('hrms_org_units')->where('level', 'section')->orderBy('id')->cursor() as $row) {
                $code = (string) ($row->code ?? '');
                $new = $this->toRoCode($code);
                if ($new === null || $new === $code) {
                    continue;
                }
                DB::table('hrms_org_units')->where('id', $row->id)->update([
                    'code' => $new,
                    'updatedAt' => $now,
                ]);
            }
        }
    }

    private function toRoCode(string $code): ?string
    {
        if ($code === '') {
            return null;
        }

        if (str_starts_with(strtoupper($code), 'SEC-')) {
            return 'RO-'.substr($code, 4);
        }

        if (str_ends_with(strtoupper($code), '-SEC')) {
            return substr($code, 0, -4).'-RO';
        }

        return null;
    }
};
