<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const WING_EXTERNAL_ID = 'org-wing-ac';

    private const OLD_NAME = 'Director General (A&C)';

    private const NEW_NAME = 'Accreditation & Certification';

    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('hrms_org_wings')) {
            DB::table('hrms_org_wings')
                ->where('externalId', self::WING_EXTERNAL_ID)
                ->update([
                    'name' => self::NEW_NAME,
                    'updatedAt' => $now,
                ]);
        }

        if (Schema::hasTable('hrms_org_units')) {
            DB::table('hrms_org_units')
                ->where('externalId', self::WING_EXTERNAL_ID)
                ->update([
                    'name' => self::NEW_NAME,
                    'updatedAt' => $now,
                ]);
        }
    }

    public function down(): void
    {
        $now = now();

        if (Schema::hasTable('hrms_org_wings')) {
            DB::table('hrms_org_wings')
                ->where('externalId', self::WING_EXTERNAL_ID)
                ->update([
                    'name' => self::OLD_NAME,
                    'updatedAt' => $now,
                ]);
        }

        if (Schema::hasTable('hrms_org_units')) {
            DB::table('hrms_org_units')
                ->where('externalId', self::WING_EXTERNAL_ID)
                ->update([
                    'name' => self::OLD_NAME,
                    'updatedAt' => $now,
                ]);
        }
    }
};
