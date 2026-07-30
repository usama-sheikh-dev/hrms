<?php

declare(strict_types=1);

/**
 * Align SO GB & AJK wing naming with other Sub Office DG wings so it appears
 * on the Wings List (filter keeps "Director General%" / excludes "Director (%").
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $externalId = 'org-so-gb-ajk-wing-dir';
        $name = 'Director General (SO GB & AJK)';
        $code = 'SO-GB-DG';
        $now = now();

        if (Schema::hasTable('hrms_org_wings')) {
            DB::table('hrms_org_wings')
                ->where('externalId', $externalId)
                ->orWhere('code', 'SO-GB-DIR')
                ->update([
                    'name' => $name,
                    'code' => $code,
                    'updatedAt' => $now,
                ]);
        }

        if (Schema::hasTable('hrms_org_units')) {
            DB::table('hrms_org_units')
                ->where('externalId', $externalId)
                ->orWhere('code', 'SO-GB-DIR')
                ->update([
                    'name' => $name,
                    'code' => $code,
                    'updatedAt' => $now,
                ]);
        }
    }

    public function down(): void
    {
        $externalId = 'org-so-gb-ajk-wing-dir';
        $now = now();

        if (Schema::hasTable('hrms_org_wings')) {
            DB::table('hrms_org_wings')
                ->where('externalId', $externalId)
                ->update([
                    'name' => 'Director (SO-GB)',
                    'code' => 'SO-GB-DIR',
                    'updatedAt' => $now,
                ]);
        }

        if (Schema::hasTable('hrms_org_units')) {
            DB::table('hrms_org_units')
                ->where('externalId', $externalId)
                ->update([
                    'name' => 'Director (SO-GB)',
                    'code' => 'SO-GB-DIR',
                    'updatedAt' => $now,
                ]);
        }
    }
};
