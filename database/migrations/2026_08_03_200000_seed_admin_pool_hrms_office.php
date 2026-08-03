<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensure Admin Pool exists as a 4th office-type row in hrms_offices.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $now = now();
        $code = 'ADMIN_POOL';
        $type = HrmsOfficeScope::ADMIN_POOL;
        $existingId = DB::table('hrms_offices')->where('code', $code)->value('id')
            ?? DB::table('hrms_offices')->where('type', $type)->value('id');

        $payload = [
            'name' => 'Admin Pool',
            'type' => $type,
            'isActive' => 1,
            'updatedAt' => $now,
        ];

        if (Schema::hasColumn('hrms_offices', 'status')) {
            $payload['status'] = 'active';
        }
        if (Schema::hasColumn('hrms_offices', 'sortOrder')) {
            $payload['sortOrder'] = 4;
        }
        if (Schema::hasColumn('hrms_offices', 'isFixed')) {
            $payload['isFixed'] = 1;
        }
        if (Schema::hasColumn('hrms_offices', 'parentId')) {
            $payload['parentId'] = null;
        }
        if (Schema::hasColumn('hrms_offices', 'tierLevel')) {
            $payload['tierLevel'] = null;
        }
        if (Schema::hasColumn('hrms_offices', 'tierId')) {
            $payload['tierId'] = null;
        }
        if (Schema::hasColumn('hrms_offices', 'externalId')) {
            $payload['externalId'] = $code;
        }
        if (Schema::hasColumn('hrms_offices', 'provinceId')) {
            $payload['provinceId'] = null;
        }

        if ($existingId) {
            DB::table('hrms_offices')->where('id', $existingId)->update([
                ...$payload,
                'code' => $code,
            ]);

            return;
        }

        DB::table('hrms_offices')->insert([
            'code' => $code,
            'createdAt' => $now,
            ...$payload,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        DB::table('hrms_offices')
            ->where('code', 'ADMIN_POOL')
            ->orWhere('type', HrmsOfficeScope::ADMIN_POOL)
            ->delete();
    }
};
